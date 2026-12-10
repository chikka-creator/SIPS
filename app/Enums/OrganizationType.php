<?php

namespace App\Enums;

enum OrganizationType: string
{
    case Osis = 'osis';
    case Ekskul = 'ekskul';

    public function label(): string
    {
        return match ($this) {
            self::Osis => 'OSIS',
            self::Ekskul => 'Ekstrakurikuler',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
