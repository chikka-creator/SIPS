<?php

namespace App\Policies;

use App\Enums\LetterStatus;
use App\Enums\UserRole;
use App\Models\Letter;
use App\Models\Organization;
use App\Models\User;

class LetterPolicy
{
    /**
     * Pengguna tidak aktif tidak boleh mengakses apa pun.
     * Sengaja tidak ada bypass untuk admin: admin boleh melihat semua
     * surat (view), tetapi tidak ikut menyetujui (review* = false).
     */
    public function before(User $user, string $ability): ?bool
    {
        return $user->isActive() ? null : false;
    }

    public function viewAny(User $user): bool
    {
        // Guard eksplisit di samping before(): before() hanya berjalan
        // lewat Gate ($user->can(...)), bukan panggilan method langsung.
        return $user->isActive();
    }

    public function view(User $user, Letter $letter): bool
    {
        if (! $user->isActive()) {
            return false;
        }
        if ($user->hasRole(UserRole::WakaKesiswaan, UserRole::KepalaSekolah, UserRole::Admin)) {
            return true;
        }

        if ($user->hasRole(UserRole::PembinaOsis)) {
            return $letter->organization?->isOsis() ?? false;
        }

        if ($user->hasRole(UserRole::Osis)) {
            return $user->isMemberOfOrganization($letter->organization_id);
        }

        if ($user->hasRole(UserRole::PembinaEkskul)) {
            return $user->isPembinaOfOrganization($letter->organization_id);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isActive()
            && $user->hasRole(UserRole::Osis, UserRole::PembinaEkskul);
    }

    /**
     * Boleh membuat surat untuk organisasi tertentu?
     * OSIS hanya untuk organisasi OSIS tempatnya terdaftar (pengurus),
     * Pembina Ekskul hanya untuk ekskul yang dibinanya.
     */
    public function createForOrganization(User $user, Organization $organization): bool
    {
        if (! $user->isActive() || ! $organization->is_active) {
            return false;
        }

        if ($user->hasRole(UserRole::Osis)) {
            return $organization->isOsis()
                && $user->isMemberOfOrganization($organization->id);
        }

        if ($user->hasRole(UserRole::PembinaEkskul)) {
            return ! $organization->isOsis()
                && $user->isPembinaOfOrganization($organization->id);
        }

        return false;
    }

    public function update(User $user, Letter $letter): bool
    {
        return $letter->created_by === $user->id
            && $letter->status->isEditable();
    }

    public function delete(User $user, Letter $letter): bool
    {
        return $letter->created_by === $user->id
            && $letter->status === LetterStatus::Draft;
    }

    public function submit(User $user, Letter $letter): bool
    {
        return $letter->created_by === $user->id
            && in_array($letter->status, [LetterStatus::Draft, LetterStatus::Revisi], true);
    }

    public function reviewPembina(User $user, Letter $letter): bool
    {
        return $user->hasRole(UserRole::PembinaOsis)
            && $letter->status === LetterStatus::DiajukanKePembina
            && ($letter->organization?->isOsis() ?? false);
    }

    public function reviewWaka(User $user, Letter $letter): bool
    {
        return $user->hasRole(UserRole::WakaKesiswaan)
            && $letter->status === LetterStatus::DiajukanKeWaka;
    }

    public function reviewKepsek(User $user, Letter $letter): bool
    {
        return $user->hasRole(UserRole::KepalaSekolah)
            && $letter->status === LetterStatus::DiajukanKeKepsek;
    }

    /**
     * Unduh file asli surat mode upload / lampiran: siapa pun yang
     * berhak melihat suratnya (pembuat, pembina terkait, peninjau)
     * boleh mengunduh untuk keperluan peninjauan. User di luar
     * organisasi tidak berhak melihat surat, jadi tidak bisa mengunduh.
     */
    public function downloadFile(User $user, Letter $letter): bool
    {
        return $this->view($user, $letter);
    }

    public function print(User $user, Letter $letter): bool
    {
        return $user->hasRole(UserRole::WakaKesiswaan)
            && $letter->status === LetterStatus::Disetujui;
    }

    /**
     * Unduh PDF surat final (disetujui/dicetak).
     * Yang berhak: pembuat surat, Waka Kesiswaan, dan Kepala Sekolah
     * yang memberi ACC final (approved_by = dirinya).
     * Admin dan pembina non-pembuat hanya melihat detail di sistem.
     */
    public function downloadPdf(User $user, Letter $letter): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if (! in_array($letter->status, [LetterStatus::Disetujui, LetterStatus::Dicetak], true)) {
            return false;
        }

        if ($letter->created_by === $user->id) {
            return true;
        }

        if ($user->hasRole(UserRole::WakaKesiswaan)) {
            return true;
        }

        return $user->hasRole(UserRole::KepalaSekolah)
            && $letter->approved_by === $user->id;
    }
}
