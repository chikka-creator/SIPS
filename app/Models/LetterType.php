<?php

namespace App\Models;

use Database\Factories\LetterTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LetterType extends Model
{
    /** @use HasFactory<LetterTypeFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'code',
        'template_view',
        'form_schema',
        'is_active',
        'requires_principal',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'form_schema' => 'array',
            'is_active' => 'boolean',
            'requires_principal' => 'boolean',
        ];
    }

    /** @return HasMany<Letter, $this> */
    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class);
    }

    /** @return HasMany<LetterNumberSequence, $this> */
    public function numberSequences(): HasMany
    {
        return $this->hasMany(LetterNumberSequence::class);
    }
}
