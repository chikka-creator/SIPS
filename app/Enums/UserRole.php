<?php

namespace App\Enums;

enum UserRole: string
{
    case Osis = 'osis';
    case PembinaOsis = 'pembina_osis';
    case PembinaEkskul = 'pembina_ekskul';
    case WakaKesiswaan = 'waka_kesiswaan';
    case KepalaSekolah = 'kepala_sekolah';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Osis => 'OSIS',
            self::PembinaOsis => 'Pembina OSIS',
            self::PembinaEkskul => 'Pembina Ekskul',
            self::WakaKesiswaan => 'Waka Kesiswaan',
            self::KepalaSekolah => 'Kepala Sekolah',
            self::Admin => 'Admin',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
