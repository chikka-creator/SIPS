<?php

namespace App\Models;

use App\Enums\OrganizationPosition;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'role',
        'nip',
        'phone',
        'is_active',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    /** @return BelongsToMany<Organization, $this> */
    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class)
            ->withPivot('position')
            ->withTimestamps();
    }

    /** @return BelongsToMany<Organization, $this> */
    public function pembinaOrganizations(): BelongsToMany
    {
        return $this->organizations()
            ->wherePivot('position', OrganizationPosition::Pembina->value);
    }

    public function isMemberOfOrganization(int $organizationId): bool
    {
        return $this->organizations()
            ->whereKey($organizationId)
            ->exists();
    }

    public function isPembinaOfOrganization(int $organizationId): bool
    {
        return $this->pembinaOrganizations()
            ->whereKey($organizationId)
            ->exists();
    }

    /** @return HasMany<Letter, $this> */
    public function createdLetters(): HasMany
    {
        return $this->hasMany(Letter::class, 'created_by');
    }

    /** @return HasMany<LetterApproval, $this> */
    public function letterApprovals(): HasMany
    {
        return $this->hasMany(LetterApproval::class, 'actor_id');
    }

    /** @return HasMany<Letter, $this> */
    public function approvedLetters(): HasMany
    {
        return $this->hasMany(Letter::class, 'approved_by');
    }
}
