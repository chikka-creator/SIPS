<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\LetterType;
use App\Models\User;

class LetterTypePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isActive() ? null : false;
    }

    /** Jenis surat (termasuk flag requires_principal) hanya dikelola admin. */
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->hasRole(UserRole::Admin);
    }

    public function create(User $user): bool
    {
        return $user->isActive() && $user->hasRole(UserRole::Admin);
    }

    public function update(User $user, LetterType $letterType): bool
    {
        return $user->isActive() && $user->hasRole(UserRole::Admin);
    }
}
