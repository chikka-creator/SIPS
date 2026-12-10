<?php

namespace App\Enums;

enum LetterStatus: string
{
    case Draft = 'draft';
    case DiajukanKePembina = 'diajukan_ke_pembina';
    case DiajukanKeWaka = 'diajukan_ke_waka';
    case DiajukanKeKepsek = 'diajukan_ke_kepsek';
    case Revisi = 'revisi';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Dicetak = 'dicetak';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::DiajukanKePembina => 'Menunggu pembina',
            self::DiajukanKeWaka => 'Menunggu Waka',
            self::DiajukanKeKepsek => 'Menunggu Kepala Sekolah',
            self::Revisi => 'Perlu revisi',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::Dicetak => 'Sudah dicetak',
        };
    }

    /** Warna badge sesuai design.md §3 (latar lembut + teks gelap). */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'bg-[#ECEEEC] text-[#4A5458]',
            self::DiajukanKePembina, self::DiajukanKeWaka, self::DiajukanKeKepsek => 'bg-[#E2EAF4] text-[#2D4A75]',
            self::Revisi => 'bg-[#F7ECD3] text-[#7A5410]',
            self::Disetujui => 'bg-[#DDEEE3] text-[#1F5A3B]',
            self::Ditolak => 'bg-[#F5DFDC] text-[#8E3029]',
            self::Dicetak => 'bg-[#E7E4F0] text-[#4B4278]',
        };
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Revisi], true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
