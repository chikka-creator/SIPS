<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class SettingPolicy
{
    /**
     * Pengaturan sekolah (termasuk kop surat & tanda tangan) boleh
     * diubah admin dan Waka Kesiswaan (brief §3: Waka "kelola tanda
     * tangan & nomor surat"; §8: admin mengelola pengaturan).
     */
    public function update(User $user): bool
    {
        return $user->isActive()
            && $user->hasRole(UserRole::Admin, UserRole::WakaKesiswaan);
    }
}
