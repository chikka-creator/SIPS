<?php

namespace App\Enums;

enum LetterMode: string
{
    case Form = 'form';
    case Upload = 'upload';

    public function label(): string
    {
        return match ($this) {
            self::Form => 'Isi formulir',
            self::Upload => 'Unggah file',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
