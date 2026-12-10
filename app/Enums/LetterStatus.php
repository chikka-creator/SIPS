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
            self::DiajukanKePembina => 'Diajukan ke Pembina OSIS',
            self::DiajukanKeWaka => 'Diajukan ke Waka Kesiswaan',
            self::DiajukanKeKepsek => 'Diajukan ke Kepala Sekolah',
            self::Revisi => 'Revisi',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::Dicetak => 'Dicetak',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'bg-gray-100 text-gray-700 ring-gray-300',
            self::DiajukanKePembina => 'bg-amber-100 text-amber-800 ring-amber-300',
            self::DiajukanKeWaka => 'bg-blue-100 text-blue-800 ring-blue-300',
            self::DiajukanKeKepsek => 'bg-indigo-100 text-indigo-800 ring-indigo-300',
            self::Revisi => 'bg-orange-100 text-orange-800 ring-orange-300',
            self::Disetujui => 'bg-green-100 text-green-800 ring-green-300',
            self::Ditolak => 'bg-red-100 text-red-800 ring-red-300',
            self::Dicetak => 'bg-emerald-100 text-emerald-900 ring-emerald-400',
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
