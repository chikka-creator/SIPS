<?php

namespace App\Models;

use App\Enums\OrganizationPosition;
use App\Enums\OrganizationType;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'type',
        'code',
        'description',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => OrganizationType::class,
            'is_active' => 'boolean',
        ];
    }

    public function isOsis(): bool
    {
        return $this->type === OrganizationType::Osis;
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('position')
            ->withTimestamps();
    }

    /** @return BelongsToMany<User, $this> */
    public function pembina(): BelongsToMany
    {
        return $this->users()
            ->wherePivot('position', OrganizationPosition::Pembina->value);
    }

    /** @return BelongsToMany<User, $this> */
    public function pengurus(): BelongsToMany
    {
        return $this->users()
            ->wherePivot('position', OrganizationPosition::Pengurus->value);
    }

    /** @return HasMany<Letter, $this> */
    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class);
    }
}
