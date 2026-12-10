<?php

namespace App\Http\Controllers;

use App\Enums\LetterMode;
use App\Enums\LetterStatus;
use App\Http\Requests\TransitionRequest;
use App\Models\Letter;
use App\Services\BlobStorageService;
use App\Services\LetterPdfService;
use App\Services\LetterWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ApprovalController extends Controller
{
    public function __construct(
        private LetterWorkflowService $workflow,
        private LetterPdfService $pdfService,
    ) {}

    public function submit(TransitionRequest $request, Letter $letter): RedirectResponse
    {
        $wasResubmit = $letter->status === LetterStatus::Revisi;

        $this->workflow->submit($request->user(), $letter);

        return redirect()->route('letters.show', $letter)
            ->with('status', $wasResubmit ? 'Surat diajukan ulang dari awal jalur persetujuan.' : 'Surat berhasil diajukan.');
    }

    public function forward(TransitionRequest $request, Letter $letter): RedirectResponse
    {
        $this->workflow->forward($request->user(), $letter, $request->validated('note'));

        return redirect()->route('letters.show', $letter)
            ->with('status', 'Surat diteruskan ke Waka Kesiswaan.');
    }

    public function approve(TransitionRequest $request, Letter $letter): RedirectResponse
    {
        $result = $this->workflow->approve($request->user(), $letter, $request->validated('note'));

        $message = $result->status === LetterStatus::DiajukanKeKepsek
            ? 'Surat di-ACC Waka Kesiswaan dan diteruskan ke Kepala Sekolah.'
            : 'Surat disetujui (ACC).';

        return redirect()->route('letters.show', $result)
            ->with('status', $message);
    }

    /**
     * Cetak oleh Waka: tandai dicetak lewat workflow, lalu unduh hasilnya —
     * PDF untuk mode form, file asli untuk mode upload.
     */
    public function print(TransitionRequest $request, Letter $letter)
    {
        $result = $this->workflow->print($request->user(), $letter);

        if ($result->mode === LetterMode::Upload) {
            abort_unless($result->file_path, 404, 'File surat tidak ditemukan.');

            $extension = strtolower(pathinfo($result->file_path, PATHINFO_EXTENSION));
            $name = (Str::slug($result->title) ?: 'surat').($extension === '' ? '' : ".{$extension}");

            $blob = app(BlobStorageService::class);

            if ($blob->isConfigured('private')) {
                $response = $blob->downloadResponse('private', $result->file_path, $name);
                abort_unless($response, 404, 'File surat tidak ditemukan.');

                return $response;
            }

            abort_unless(Storage::disk('local')->exists($result->file_path), 404, 'File surat tidak ditemukan.');

            return Storage::disk('local')->download($result->file_path, $name);
        }

        return $this->pdfService->downloadResponse($result);
    }

    public function revise(TransitionRequest $request, Letter $letter): RedirectResponse
    {
        $this->workflow->revise($request->user(), $letter, $request->validated('note'));

        return redirect()->route('letters.show', $letter)
            ->with('status', 'Surat dikembalikan untuk direvisi.');
    }

    public function reject(TransitionRequest $request, Letter $letter): RedirectResponse
    {
        $this->workflow->reject($request->user(), $letter, $request->validated('note'));

        return redirect()->route('letters.show', $letter)
            ->with('status', 'Surat ditolak.');
    }
}
