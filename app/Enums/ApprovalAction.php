<?php

namespace App\Enums;

enum ApprovalAction: string
{
    case Submit = 'submit';
    case Forward = 'forward';
    case Approve = 'approve';
    case Revise = 'revise';
    case Reject = 'reject';
    case Print = 'print';
    case Resubmit = 'resubmit';

    public function label(): string
    {
        return match ($this) {
            self::Submit => 'Mengajukan',
            self::Forward => 'Meneruskan',
            self::Approve => 'Menyetujui (ACC)',
            self::Revise => 'Meminta Revisi',
            self::Reject => 'Menolak',
            self::Print => 'Mencetak',
            self::Resubmit => 'Mengajukan Ulang',
        };
    }

    public function requiresNote(): bool
    {
        return in_array($this, [self::Revise, self::Reject], true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
