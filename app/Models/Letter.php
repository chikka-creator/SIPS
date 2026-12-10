<?php

namespace App\Models;

use App\Enums\LetterMode;
use App\Enums\LetterStatus;
use App\Enums\LetterStep;
use App\Enums\OrganizationType;
use App\Enums\UserRole;
use Database\Factories\LetterFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Letter extends Model
{
    /** @use HasFactory<LetterFactory> */
    use HasFactory, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'organization_id',
        'letter_type_id',
        'created_by',
        'mode',
        'title',
        'content',
        'file_path',
        'activity_date_start',
        'activity_date_end',
        'location',
        'status',
        'current_step',
        'letter_number',
        'approved_at',
        'approved_by',
        'printed_at',
        'submitted_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'mode' => LetterMode::class,
            'status' => LetterStatus::class,
            'current_step' => LetterStep::class,
            'content' => 'array',
            'activity_date_start' => 'date',
            'activity_date_end' => 'date',
            'approved_at' => 'datetime',
            'printed_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<LetterType, $this> */
    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return HasMany<LetterApproval, $this> */
    public function approvals(): HasMany
    {
        return $this->hasMany(LetterApproval::class)->orderBy('created_at');
    }

    /** @return HasMany<LetterAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(LetterAttachment::class);
    }

    /**
     * Surat yang boleh dilihat pengguna (selaras dengan LetterPolicy::view).
     *
     * @param  Builder<Letter>  $query
     * @return Builder<Letter>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasRole(UserRole::WakaKesiswaan, UserRole::KepalaSekolah, UserRole::Admin)) {
            return $query;
        }

        if ($user->hasRole(UserRole::PembinaOsis)) {
            return $query->whereHas(
                'organization',
                fn (Builder $org) => $org->where('type', OrganizationType::Osis->value)
            );
        }

        if ($user->hasRole(UserRole::PembinaEkskul)) {
            $organizationIds = $user->pembinaOrganizations()->pluck('organizations.id');

            return $query->whereIn('organization_id', $organizationIds);
        }

        // OSIS: hanya organisasi tempat mereka terdaftar.
        $organizationIds = $user->organizations()->pluck('organizations.id');

        return $query->whereIn('organization_id', $organizationIds);
    }
}
