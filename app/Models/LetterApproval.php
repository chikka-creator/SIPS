<?php

namespace App\Models;

use App\Enums\ApprovalAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterApproval extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'letter_id',
        'actor_id',
        'action',
        'from_status',
        'to_status',
        'note',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'action' => ApprovalAction::class,
        ];
    }

    /** @return BelongsTo<Letter, $this> */
    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
