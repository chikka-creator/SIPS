<?php

namespace App\Http\Controllers;

use App\Enums\LetterStatus;
use App\Http\Requests\TransitionRequest;
use App\Models\Letter;
use App\Services\LetterPdfService;
use App\Services\LetterWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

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
     * Cetak oleh Waka: tandai dicetak lewat workflow, lalu unduh PDF-nya.
     */
    public function print(TransitionRequest $request, Letter $letter): Response
    {
        $result = $this->workflow->print($request->user(), $letter);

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
