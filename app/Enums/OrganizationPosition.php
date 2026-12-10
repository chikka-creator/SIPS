<?php

namespace App\Enums;

enum OrganizationPosition: string
{
    case Pembina = 'pembina';
    case Pengurus = 'pengurus';

    public function label(): string
    {
        return match ($this) {
            self::Pembina => 'Pembina',
            self::Pengurus => 'Pengurus',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
