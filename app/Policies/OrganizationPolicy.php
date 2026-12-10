<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isActive() ? null : false;
    }

    public function viewAny(User $user): bool
    {
        return $user->isActive()
            && $user->hasRole(UserRole::Admin, UserRole::WakaKesiswaan);
    }

    public function create(User $user): bool
    {
        return $user->isActive()
            && $user->hasRole(UserRole::Admin, UserRole::WakaKesiswaan);
    }

    /**
     * Admin boleh mengelola semua organisasi.
     * Waka hanya organisasi bertipe ekskul (tidak boleh mengubah OSIS).
     * Pembatasan tipe pada form submission ditegakkan juga di Form Request.
     */
    public function update(User $user, Organization $organization): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->hasRole(UserRole::Admin)) {
            return true;
        }

        return $user->hasRole(UserRole::WakaKesiswaan) && ! $organization->isOsis();
    }
}
