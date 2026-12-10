<?php

namespace App\Enums;

enum LetterStep: string
{
    case Pembina = 'pembina';
    case Waka = 'waka';
    case Kepsek = 'kepsek';

    public function label(): string
    {
        return match ($this) {
            self::Pembina => 'Pembina OSIS',
            self::Waka => 'Waka Kesiswaan',
            self::Kepsek => 'Kepala Sekolah',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
