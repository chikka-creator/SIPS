<?php

namespace App\Services;

use App\Enums\ApprovalAction;
use App\Enums\LetterStatus;
use App\Enums\LetterStep;
use App\Enums\UserRole;
use App\Models\Letter;
use App\Models\User;
use App\Notifications\LetterWorkflowNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya tempat transisi status surat (brief §4.4 & §10.2).
 * Controller tidak boleh mengubah letters.status secara langsung.
 * Setiap transisi: DB transaction + row lock + baris letter_approvals
 * + notifikasi in-app kepada pihak berikutnya / pembuat surat.
 */
class LetterWorkflowService
{
    public function __construct(
        private LetterNumberService $numberService,
    ) {}

    public function submit(User $actor, Letter $letter): Letter
    {
        return DB::transaction(function () use ($actor, $letter) {
            $letter = $this->lockLetter($letter);
            $this->ensureCan($actor, 'submit', $letter);

            $from = $letter->status;

            if (! in_array($from, [LetterStatus::Draft, LetterStatus::Revisi], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Surat hanya dapat diajukan dari status draft atau revisi.',
                ]);
            }

            $isOsis = $letter->organization?->isOsis() ?? false;
            $to = $isOsis ? LetterStatus::DiajukanKePembina : LetterStatus::DiajukanKeWaka;
            $step = $isOsis ? LetterStep::Pembina : LetterStep::Waka;
            $action = $from === LetterStatus::Revisi ? ApprovalAction::Resubmit : ApprovalAction::Submit;

            $letter->update([
                'status' => $to,
                'current_step' => $step,
                'submitted_at' => now(),
            ]);

            $this->log($actor, $letter, $action, $from, $to, null);

            $recipients = $isOsis ? $this->pembinaOsisRecipients($letter) : $this->roleUsers(UserRole::WakaKesiswaan);
            $stepLabel = $isOsis ? 'Pembina OSIS' : 'Waka Kesiswaan';
            $this->notify($actor, $recipients, $letter, "Surat {$letter->title} diajukan ke {$stepLabel} untuk ditinjau.", $action === ApprovalAction::Resubmit ? 'resubmitted' : 'submitted');

            return $letter->refresh();
        });
    }

    public function forward(User $actor, Letter $letter, ?string $note = null): Letter
    {
        return DB::transaction(function () use ($actor, $letter, $note) {
            $letter = $this->lockLetter($letter);
            $this->ensureCan($actor, 'reviewPembina', $letter);
            $this->ensureStatus($letter, LetterStatus::DiajukanKePembina);

            $from = $letter->status;
            $to = LetterStatus::DiajukanKeWaka;

            $letter->update([
                'status' => $to,
                'current_step' => LetterStep::Waka,
            ]);

            $this->log($actor, $letter, ApprovalAction::Forward, $from, $to, $note);
            $this->notify($actor, $this->roleUsers(UserRole::WakaKesiswaan), $letter, "Surat {$letter->title} diteruskan Pembina OSIS ke Waka Kesiswaan.", 'forwarded');

            return $letter->refresh();
        });
    }

    /**
     * ACC. Bila jenis surat mensyaratkan Kepala Sekolah
     * (letter_types.requires_principal) dan aktor adalah Waka,
     * ACC Waka meneruskan ke Kepala Sekolah — belum final.
     * Selain itu ACC bersifat final (status disetujui).
     */
    public function approve(User $actor, Letter $letter, ?string $note = null): Letter
    {
        return DB::transaction(function () use ($actor, $letter, $note) {
            $letter = $this->lockLetter($letter);
            $from = $letter->status;

            if ($from === LetterStatus::DiajukanKeWaka) {
                $this->ensureCan($actor, 'reviewWaka', $letter);

                if ($letter->letterType?->requires_principal) {
                    $to = LetterStatus::DiajukanKeKepsek;

                    $letter->update([
                        'status' => $to,
                        'current_step' => LetterStep::Kepsek,
                    ]);

                    $this->log($actor, $letter, ApprovalAction::Forward, $from, $to, $note);
                    $this->notify($actor, $this->roleUsers(UserRole::KepalaSekolah), $letter, "Surat {$letter->title} telah disetujui Waka Kesiswaan dan diteruskan ke Kepala Sekolah.", 'forwarded_to_kepsek');

                    return $letter->refresh();
                }
            } elseif ($from === LetterStatus::DiajukanKeKepsek) {
                $this->ensureCan($actor, 'reviewKepsek', $letter);
            } else {
                // Status tidak pada tahap peninjauan mana pun.
                $this->ensureCan($actor, 'reviewWaka', $letter);
                $this->ensureStatus($letter, LetterStatus::DiajukanKeWaka);
            }

            $to = LetterStatus::Disetujui;
            $approvedAt = now();

            // Nomor surat resmi diterbitkan hanya pada ACC final,
            // di dalam transaksi yang sama (row lock pada urutan nomor).
            $letter->update([
                'status' => $to,
                'current_step' => null,
                'approved_at' => $approvedAt,
                'approved_by' => $actor->id,
                'letter_number' => $this->numberService->generateFor($letter, $approvedAt),
            ]);

            $this->log($actor, $letter, ApprovalAction::Approve, $from, $to, $note);
            $this->notifyCreator($actor, $letter, "Surat {$letter->title} telah disetujui.", 'approved');

            return $letter->refresh();
        });
    }

    /**
     * Tandai surat yang disetujui sebagai sudah dicetak (oleh Waka).
     * Mengunduh PDF dilakukan lewat LetterPdfService; aksi ini hanya
     * mencatat pencetakan pada status & riwayat.
     */
    public function print(User $actor, Letter $letter): Letter
    {
        return DB::transaction(function () use ($actor, $letter) {
            $letter = $this->lockLetter($letter);
            $this->ensureCan($actor, 'print', $letter);
            $this->ensureStatus($letter, LetterStatus::Disetujui);

            $from = $letter->status;
            $to = LetterStatus::Dicetak;

            $letter->update([
                'status' => $to,
                'printed_at' => now(),
            ]);

            $this->log($actor, $letter, ApprovalAction::Print, $from, $to, null);
            $this->notifyCreator($actor, $letter, "Surat {$letter->title} telah dicetak oleh Waka Kesiswaan.", 'printed');

            return $letter->refresh();
        });
    }

    public function revise(User $actor, Letter $letter, ?string $note): Letter
    {
        return $this->rejectOrRevise($actor, $letter, $note, ApprovalAction::Revise, LetterStatus::Revisi);
    }

    public function reject(User $actor, Letter $letter, ?string $note): Letter
    {
        return $this->rejectOrRevise($actor, $letter, $note, ApprovalAction::Reject, LetterStatus::Ditolak);
    }

    private function rejectOrRevise(User $actor, Letter $letter, ?string $note, ApprovalAction $action, LetterStatus $to): Letter
    {
        return DB::transaction(function () use ($actor, $letter, $note, $action, $to) {
            $letter = $this->lockLetter($letter);

            if (trim((string) $note) === '') {
                throw ValidationException::withMessages([
                    'note' => 'Catatan wajib diisi saat meminta revisi atau menolak surat.',
                ]);
            }

            $ability = match ($letter->status) {
                LetterStatus::DiajukanKePembina => 'reviewPembina',
                LetterStatus::DiajukanKeWaka => 'reviewWaka',
                LetterStatus::DiajukanKeKepsek => 'reviewKepsek',
                default => null,
            };

            if ($ability === null) {
                throw ValidationException::withMessages([
                    'status' => 'Surat tidak sedang menunggu peninjauan.',
                ]);
            }

            $this->ensureCan($actor, $ability, $letter);

            $from = $letter->status;

            $letter->update([
                'status' => $to,
                'current_step' => null,
            ]);

            $this->log($actor, $letter, $action, $from, $to, trim((string) $note));

            $verb = $action === ApprovalAction::Revise ? 'diminta revisi' : 'ditolak';
            $this->notifyCreator($actor, $letter, "Surat {$letter->title} {$verb}. Catatan: ".trim((string) $note), $action === ApprovalAction::Revise ? 'revised' : 'rejected');

            return $letter->refresh();
        });
    }

    private function lockLetter(Letter $letter): Letter
    {
        return Letter::query()->lockForUpdate()->findOrFail($letter->id);
    }

    private function ensureCan(User $actor, string $ability, Letter $letter): void
    {
        if (! $actor->can($ability, $letter)) {
            throw new AuthorizationException('Anda tidak berhak melakukan aksi ini pada surat tersebut.');
        }
    }

    private function ensureStatus(Letter $letter, LetterStatus $expected): void
    {
        if ($letter->status !== $expected) {
            throw ValidationException::withMessages([
                'status' => "Surat harus berstatus {$expected->label()}.",
            ]);
        }
    }

    private function log(User $actor, Letter $letter, ApprovalAction $action, LetterStatus $from, LetterStatus $to, ?string $note): void
    {
        $letter->approvals()->create([
            'actor_id' => $actor->id,
            'action' => $action,
            'from_status' => $from->value,
            'to_status' => $to->value,
            'note' => $note,
        ]);
    }

    /** @param Collection<int, User>|iterable<User> $recipients */
    private function notify(User $actor, iterable $recipients, Letter $letter, string $message, string $event = 'updated'): void
    {
        foreach ($recipients as $recipient) {
            if ($recipient->id === $actor->id) {
                continue;
            }

            $recipient->notify(new LetterWorkflowNotification(
                letterId: $letter->id,
                letterTitle: $letter->title,
                message: $message,
                status: $letter->status->value,
                event: $event,
            ));
        }
    }

    private function notifyCreator(User $actor, Letter $letter, string $message, string $event = 'updated'): void
    {
        $creator = $letter->creator;

        if ($creator) {
            $this->notify($actor, [$creator], $letter, $message, $event);
        }
    }

    /** @return Collection<int, User> */
    private function roleUsers(UserRole $role): Collection
    {
        return User::query()
            ->where('role', $role->value)
            ->where('is_active', true)
            ->get();
    }

    /** @return Collection<int, User> */
    private function pembinaOsisRecipients(Letter $letter): Collection
    {
        // Lewat relasi pembina() organisasi — wherePivot di dalam
        // whereHas callback tidak memiliki konteks relasi dan
        // menghasilkan SQL yang salah di MySQL.
        $recipients = $letter->organization
            ? $letter->organization->pembina()
                ->where('role', UserRole::PembinaOsis->value)
                ->where('is_active', true)
                ->get()
            : new Collection;

        // Fallback: bila organisasi OSIS belum punya pembina tertaut,
        // tetap beri tahu semua Pembina OSIS aktif.
        return $recipients->isNotEmpty()
            ? $recipients
            : $this->roleUsers(UserRole::PembinaOsis);
    }
}
