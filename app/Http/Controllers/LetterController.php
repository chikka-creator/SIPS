<?php

namespace App\Http\Controllers;

use App\Enums\LetterMode;
use App\Enums\LetterStatus;
use App\Http\Requests\StoreLetterRequest;
use App\Http\Requests\UpdateLetterRequest;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\Organization;
use App\Models\Setting;
use App\Models\User;
use App\Policies\LetterPolicy;
use App\Services\LetterPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class LetterController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Letter::class);

        $status = LetterStatus::tryFrom((string) $request->query('status', ''));

        $letters = Letter::query()
            ->visibleTo($request->user())
            ->with(['organization', 'letterType', 'creator'])
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($request->filled('q'), fn ($query) => $query->where('title', 'like', '%'.$request->query('q').'%'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('letters.index', [
            'letters' => $letters,
            'statuses' => LetterStatus::cases(),
            'selectedStatus' => $status?->value,
        ]);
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

    public function store(StoreLetterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $letter = Letter::query()->create([
            'organization_id' => $validated['organization_id'],
            'letter_type_id' => $validated['letter_type_id'],
            'created_by' => $request->user()->id,
            'mode' => LetterMode::Form,
            'title' => $validated['title'],
            'content' => $request->letterContent(),
            'activity_date_start' => $validated['activity_date_start'] ?? null,
            'activity_date_end' => $validated['activity_date_end'] ?? null,
            'location' => $validated['location'] ?? null,
            'status' => LetterStatus::Draft,
            'current_step' => null,
        ]);

        return redirect()->route('letters.show', $letter)
            ->with('status', 'Surat disimpan sebagai draft. Periksa pratinjau, lalu ajukan bila sudah benar.');
    }

    public function show(Letter $letter): View
    {
        $this->authorize('view', $letter);

        $letter->loadMissing(['organization', 'letterType', 'creator', 'approver', 'approvals.actor', 'attachments']);

        return view('letters.show', [
            'letter' => $letter,
            'settings' => $this->settingsValues(),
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

    public function update(UpdateLetterRequest $request, Letter $letter): RedirectResponse
    {
        $validated = $request->validated();

        $letter->update([
            'organization_id' => $validated['organization_id'],
            'letter_type_id' => $validated['letter_type_id'],
            'title' => $validated['title'],
            'content' => $request->letterContent(),
            'activity_date_start' => $validated['activity_date_start'] ?? null,
            'activity_date_end' => $validated['activity_date_end'] ?? null,
            'location' => $validated['location'] ?? null,
        ]);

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
            abort(422, 'PDF hanya dapat dibuat untuk surat mode formulir. Surat mode upload diunduh file aslinya (Fase 4).');
        }

        return $pdfService->downloadResponse($letter);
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

    /** @return array<string, ?string> */
    private function settingsValues(): array
    {
        return Setting::query()->pluck('value', 'key')->all();
    }
}
