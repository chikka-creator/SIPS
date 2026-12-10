<?php

namespace App\Http\Controllers;

use App\Enums\LetterMode;
use App\Enums\LetterStatus;
use App\Enums\UserRole;
use App\Http\Requests\StoreLetterRequest;
use App\Http\Requests\UpdateLetterRequest;
use App\Models\Letter;
use App\Models\LetterAttachment;
use App\Models\LetterType;
use App\Models\Organization;
use App\Models\Setting;
use App\Models\User;
use App\Policies\LetterPolicy;
use App\Services\BlobStorageService;
use App\Services\LetterPdfService;
use App\Services\LetterWorkflowService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Letter::class);

        $selectedStatus = LetterStatus::tryFrom((string) $request->query('status', ''));
        $isQueue = in_array($selectedStatus, [
            LetterStatus::DiajukanKePembina,
            LetterStatus::DiajukanKeWaka,
            LetterStatus::DiajukanKeKepsek,
        ], true);

        $letters = $this->filteredLetters($request)
            ->when($isQueue, fn ($query) => $query->oldest(), fn ($query) => $query->latest())
            ->paginate(15)
            ->withQueryString();

        return view('letters.index', [
            'letters' => $letters,
            'statuses' => LetterStatus::cases(),
            'selectedStatus' => $selectedStatus?->value,
            'organizations' => $this->filterOrganizations($request->user()),
            'letterTypes' => LetterType::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Ekspor daftar surat (CSV) sesuai filter & hak melihat pengguna.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Letter::class);

        $letters = $this->filteredLetters($request)->latest()->get();

        return response()->streamDownload(function () use ($letters) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // BOM agar rapi dibuka di Excel

            fputcsv($handle, [
                'Nomor Surat', 'Judul', 'Organisasi', 'Jenis Surat', 'Mode', 'Status',
                'Pembuat', 'Tanggal Kegiatan Mulai', 'Tanggal Kegiatan Selesai',
                'Diajukan Pada', 'Disetujui Oleh', 'Tanggal ACC', 'Dicetak Pada',
            ]);

            foreach ($letters as $letter) {
                fputcsv($handle, [
                    $letter->letter_number,
                    $letter->title,
                    $letter->organization?->name,
                    $letter->letterType?->name,
                    $letter->mode->label(),
                    $letter->status->label(),
                    $letter->creator?->name,
                    $letter->activity_date_start?->format('Y-m-d'),
                    $letter->activity_date_end?->format('Y-m-d'),
                    $letter->submitted_at?->format('Y-m-d H:i'),
                    $letter->approver?->name,
                    $letter->approved_at?->format('Y-m-d H:i'),
                    $letter->printed_at?->format('Y-m-d H:i'),
                ]);
            }

            fclose($handle);
        }, 'daftar-surat-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Query arsip surat: selalu dibatasi hak melihat pengguna (visibleTo),
     * lalu difilter parameter yang tersedia.
     *
     * @return Builder<Letter>
     */
    private function filteredLetters(Request $request): Builder
    {
        $status = LetterStatus::tryFrom((string) $request->query('status', ''));

        return Letter::query()
            ->visibleTo($request->user())
            ->with(['organization', 'letterType', 'creator', 'approver'])
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($request->filled('q'), fn ($query) => $query->where('title', 'like', '%'.$request->query('q').'%'))
            ->when($request->filled('organization_id'), fn ($query) => $query->where('organization_id', $request->query('organization_id')))
            ->when($request->filled('letter_type_id'), fn ($query) => $query->where('letter_type_id', $request->query('letter_type_id')))
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('created_at', '>=', $request->query('date_from')))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('created_at', '<=', $request->query('date_to')));
    }

    /** @return Collection<int, Organization> */
    private function filterOrganizations(User $user): Collection
    {
        $privileged = $user->hasRole(
            UserRole::WakaKesiswaan,
            UserRole::KepalaSekolah,
            UserRole::Admin,
        );

        $query = Organization::query()->orderBy('name');

        if (! $privileged) {
            $query->whereIn('id', $user->organizations()->pluck('organizations.id'));
        }

        return $query->get();
    }

    public function create(): View
    {
        $this->authorize('create', Letter::class);

        return view('letters.create', [
            'letter' => new Letter,
            'organizations' => $this->allowedOrganizations(auth()->user()),
            'letterTypes' => $this->activeLetterTypes(),
        ]);
    }

    public function store(StoreLetterRequest $request, LetterWorkflowService $workflow): RedirectResponse
    {
        $validated = $request->validated();
        $mode = LetterMode::from($validated['mode']);

        // Upload file dilakukan di luar transaksi DB: HTTP ke Blob di
        // dalam transaksi bisa membuat koneksi pooled Neon timeout dan
        // transaksi abort (25P02 di production).
        $letter = Letter::query()->create([
            'organization_id' => $validated['organization_id'],
            'letter_type_id' => $validated['letter_type_id'],
            'created_by' => $request->user()->id,
            'mode' => $mode,
            'title' => $validated['title'],
            'content' => $request->letterContent(),
            'activity_date_start' => $validated['activity_date_start'] ?? null,
            'activity_date_end' => $validated['activity_date_end'] ?? null,
            'location' => $validated['location'] ?? null,
            'status' => LetterStatus::Draft,
            'current_step' => null,
        ]);

        if ($mode === LetterMode::Upload && $request->hasFile('file')) {
            $letter->update([
                'file_path' => $this->storePrivateFile($request->file('file'), $letter, 'surat'),
            ]);
        }

        $this->storeAttachments($request, $letter);

        if ($request->input('intent') === 'submit') {
            return $this->submitAfterSave($workflow, $request->user(), $letter, 'Surat berhasil diajukan.');
        }

        $message = $mode === LetterMode::Upload
            ? 'Surat upload disimpan sebagai draft. Periksa detailnya, lalu ajukan bila sudah benar.'
            : 'Surat disimpan sebagai draft. Periksa pratinjau, lalu ajukan bila sudah benar.';

        return redirect()->route('letters.show', $letter)->with('status', $message);
    }

    public function show(Letter $letter): View
    {
        $this->authorize('view', $letter);

        $letter->loadMissing(['organization', 'letterType', 'creator', 'approver', 'approvals.actor', 'attachments']);

        return view('letters.show', [
            'letter' => $letter,
            'settings' => $this->settingsValues(),
            'approvalSteps' => $this->approvalSteps($letter),
        ]);
    }

    public function edit(Letter $letter): View
    {
        $this->authorize('update', $letter);

        return view('letters.edit', [
            'letter' => $letter,
            'organizations' => $this->allowedOrganizations(auth()->user()),
            'letterTypes' => $this->activeLetterTypes(),
        ]);
    }

    public function update(UpdateLetterRequest $request, Letter $letter, LetterWorkflowService $workflow): RedirectResponse
    {
        $validated = $request->validated();
        $mode = LetterMode::from($validated['mode']);

        // Upload file baru dilakukan sebelum transaksi DB; file lama
        // dihapus setelah transaksi commit (hindari HTTP di dalam tx).
        $oldFilePath = $letter->file_path;
        $newFilePath = null;

        if ($mode === LetterMode::Upload && $request->hasFile('file')) {
            $newFilePath = $this->storePrivateFile($request->file('file'), $letter, 'surat');
        }

        $content = $request->letterContent();

        DB::transaction(function () use ($validated, $mode, $letter, $newFilePath, $content) {
            $letter->update([
                'organization_id' => $validated['organization_id'],
                'letter_type_id' => $validated['letter_type_id'],
                'mode' => $mode,
                'title' => $validated['title'],
                'content' => $content,
                'activity_date_start' => $validated['activity_date_start'] ?? null,
                'activity_date_end' => $validated['activity_date_end'] ?? null,
                'location' => $validated['location'] ?? null,
                'file_path' => $mode === LetterMode::Upload
                    ? ($newFilePath ?? $letter->file_path)
                    : null,
            ]);
        });

        if ($oldFilePath && ($newFilePath !== null || $mode === LetterMode::Form)) {
            $this->deletePrivateFile($oldFilePath);
        }

        $this->storeAttachments($request, $letter);

        if ($request->input('intent') === 'submit') {
            return $this->submitAfterSave($workflow, $request->user(), $letter, 'Surat berhasil diajukan ulang.');
        }

        return redirect()->route('letters.show', $letter)
            ->with('status', 'Surat berhasil diperbarui.');
    }

    public function destroy(Letter $letter): RedirectResponse
    {
        $this->authorize('delete', $letter);

        $letter->delete();

        return redirect()->route('letters.index')
            ->with('status', 'Surat draft berhasil dihapus.');
    }

    public function downloadPdf(Letter $letter, LetterPdfService $pdfService): Response
    {
        $this->authorize('downloadPdf', $letter);

        if ($letter->mode !== LetterMode::Form) {
            abort(422, 'PDF hanya dapat dibuat untuk surat mode formulir. Surat mode upload diunduh file aslinya.');
        }

        return $pdfService->downloadResponse($letter);
    }

    /**
     * Unduh file asli surat mode upload dari disk privat (ber-otorisasi).
     */
    public function downloadFile(Letter $letter)
    {
        $this->authorize('downloadFile', $letter);

        abort_unless(
            $letter->mode === LetterMode::Upload && $letter->file_path,
            404,
            'File surat tidak ditemukan.'
        );

        $blob = app(BlobStorageService::class);

        if ($blob->isConfigured('private')) {
            $response = $blob->downloadResponse('private', $letter->file_path, $this->downloadName($letter->title, $letter->file_path));
            abort_unless($response, 404, 'File surat tidak ditemukan.');

            return $response;
        }

        abort_unless(Storage::disk('local')->exists($letter->file_path), 404, 'File surat tidak ditemukan.');

        return Storage::disk('local')->download(
            $letter->file_path,
            $this->downloadName($letter->title, $letter->file_path)
        );
    }

    public function downloadAttachment(Letter $letter, LetterAttachment $attachment)
    {
        $this->authorize('downloadFile', $letter);
        abort_unless($attachment->letter_id === $letter->id, 404);

        $letter->loadMissing('organization');
        $name = $attachment->original_name ?: $this->downloadName($letter->title, $attachment->file_path);

        $blob = app(BlobStorageService::class);

        if ($blob->isConfigured('private')) {
            $response = $blob->downloadResponse('private', $attachment->file_path, $name);
            abort_unless($response, 404, 'Lampiran tidak ditemukan.');

            return $response;
        }

        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404, 'Lampiran tidak ditemukan.');

        return Storage::disk('local')->download($attachment->file_path, $name);
    }

    public function destroyAttachment(Letter $letter, LetterAttachment $attachment): RedirectResponse
    {
        $this->authorize('update', $letter);
        abort_unless($attachment->letter_id === $letter->id, 404);

        $this->deletePrivateFile($attachment->file_path);
        $attachment->delete();

        return redirect()->route('letters.show', $letter)
            ->with('status', 'Lampiran berhasil dihapus.');
    }

    public function preview(Letter $letter): View
    {
        $this->authorize('view', $letter);

        $letter->loadMissing(['organization', 'letterType', 'creator']);

        $template = $letter->letterType?->template_view;
        $templateView = $template && view()->exists($template)
            ? $template
            : 'letters.templates.generic';

        return view('letters.preview', [
            'letter' => $letter,
            'settings' => $this->settingsValues(),
            'templateView' => $templateView,
        ]);
    }

    /**
     * Langkah lembar persetujuan untuk detail surat (design.md §6).
     *
     * @return list<array{key: string, label: string, state: string, actorName: ?string, actionLabel: ?string, at: mixed, note: ?string}>
     */
    private function approvalSteps(Letter $letter): array
    {
        $approvals = $letter->approvals;

        $lastAction = function (array $actions, ?UserRole $role = null) use ($approvals) {
            $matching = $approvals->filter(function ($approval) use ($actions, $role) {
                if (! in_array($approval->action->value, $actions, true)) {
                    return false;
                }

                return $role === null || $approval->actor?->role === $role;
            });

            return $matching->last();
        };

        $submission = $lastAction(['submit', 'resubmit']);
        $pembinaAction = $lastAction(['forward', 'revise', 'reject'], UserRole::PembinaOsis);
        $wakaAction = $lastAction(['forward', 'approve', 'revise', 'reject'], UserRole::WakaKesiswaan);
        $kepsekAction = $lastAction(['approve', 'revise', 'reject'], UserRole::KepalaSekolah);

        $step = function (string $key, string $label, string $state, $action) {
            return [
                'key' => $key,
                'label' => $label,
                'state' => $state,
                'actorName' => $action?->actor?->name,
                'actionLabel' => $action?->action->label(),
                'at' => $action?->created_at,
                'note' => $action?->note,
            ];
        };

        $steps = [
            $step(
                'pengaju',
                'Pengaju',
                $submission ? 'done' : 'current',
                $submission
            ),
        ];

        if ($letter->organization?->isOsis()) {
            $steps[] = $step(
                'pembina',
                'Pembina OSIS',
                $pembinaAction || $wakaAction || $kepsekAction
                    ? 'done'
                    : ($letter->status === LetterStatus::DiajukanKePembina ? 'current' : 'upcoming'),
                $pembinaAction
            );
        }

        $steps[] = $step(
            'waka',
            'Waka Kesiswaan',
            $wakaAction || $kepsekAction
                ? 'done'
                : ($letter->status === LetterStatus::DiajukanKeWaka ? 'current' : 'upcoming'),
            $wakaAction
        );

        if ($letter->letterType?->requires_principal) {
            $steps[] = $step(
                'kepsek',
                'Kepala Sekolah',
                $kepsekAction
                    ? 'done'
                    : ($letter->status === LetterStatus::DiajukanKeKepsek ? 'current' : 'upcoming'),
                $kepsekAction
            );
        }

        return $steps;
    }

    /** @return Collection<int, Organization> */
    private function allowedOrganizations(User $user): Collection
    {
        $policy = app(LetterPolicy::class);

        return $user->organizations()
            ->where('organizations.is_active', true)
            ->orderBy('organizations.name')
            ->get()
            ->filter(fn (Organization $organization) => $policy->createForOrganization($user, $organization))
            ->values();
    }

    /** @return Collection<int, LetterType> */
    private function activeLetterTypes(): Collection
    {
        return LetterType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * Simpan file privat dengan nama acak: letters/{id}/{prefix}-{random}.{ext}.
     * Ke Vercel Blob (privat) bila token tersedia, selain itu disk local.
     * Database hanya menyimpan pathname — formatnya sama di kedua jalur.
     */
    private function storePrivateFile(UploadedFile $file, Letter $letter, string $prefix): string
    {
        $extension = strtolower($file->extension() ?: 'bin');
        $directory = "letters/{$letter->id}";
        $filename = "{$prefix}-".Str::random(40).".{$extension}";
        $pathname = "{$directory}/{$filename}";

        $blob = app(BlobStorageService::class);

        if ($blob->isConfigured('private')) {
            $blob->putFile('private', $pathname, $file, $file->getMimeType() ?: 'application/octet-stream');

            return $pathname;
        }

        Storage::disk('local')->putFileAs($directory, $file, $filename);

        return $pathname;
    }

    private function storeAttachments(Request $request, Letter $letter): void
    {
        if (! $request->hasFile('attachments')) {
            return;
        }

        foreach ((array) $request->file('attachments') as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $letter->attachments()->create([
                'file_path' => $this->storePrivateFile($file, $letter, 'lampiran'),
                'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getClientMimeType() ?? 'application/octet-stream',
                'size' => (int) $file->getSize(),
            ]);
        }
    }

    private function deletePrivateFile(?string $path): void
    {
        if (! $path) {
            return;
        }

        $blob = app(BlobStorageService::class);

        if ($blob->isConfigured('private')) {
            $blob->delete('private', $path);

            return;
        }

        if (Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    private function submitAfterSave(LetterWorkflowService $workflow, User $user, Letter $letter, string $message): RedirectResponse
    {
        try {
            $workflow->submit($user, $letter);
        } catch (ValidationException $e) {
            return redirect()->route('letters.show', $letter)->withErrors($e->validator);
        }

        return redirect()->route('letters.show', $letter)->with('status', $message);
    }

    private function downloadName(string $title, string $storedPath): string
    {
        $extension = strtolower(pathinfo($storedPath, PATHINFO_EXTENSION));
        $slug = Str::slug($title) ?: 'surat';

        return $extension === '' ? $slug : "{$slug}.{$extension}";
    }

    /** @return array<string, ?string> */
    private function settingsValues(): array
    {
        return Setting::query()->pluck('value', 'key')->all();
    }
}
