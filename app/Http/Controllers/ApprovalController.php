<?php

namespace App\Http\Controllers;

use App\Enums\LetterStatus;
use App\Http\Requests\TransitionRequest;
use App\Models\Letter;
use App\Services\LetterWorkflowService;
use Illuminate\Http\RedirectResponse;

class ApprovalController extends Controller
{
    public function __construct(
        private LetterWorkflowService $workflow,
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
