<?php

namespace App\Services;

use App\Models\Letter;
use App\Models\LetterNumberSequence;
use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Penomoran surat resmi saat ACC final (brief §6).
 *
 * Urut dihitung per (tahun, jenis surat) dalam transaksi dengan
 * row lock (lockForUpdate) agar tidak ada nomor ganda.
 * Format dibaca dari settings.letter_number_format dengan placeholder:
 * {urut} {kode_jenis} {kode_org} {bulan_romawi} {tahun}.
 * Urut memakai padding minimal 3 digit (012) — keputusan Fase 3.
 * Bulan/tahun diambil dari tanggal ACC final.
 */
class LetterNumberService
{
    private const DEFAULT_FORMAT = '{urut}/{kode_jenis}/{kode_org}/{bulan_romawi}/{tahun}';

    /** @var list<string> */
    private const ROMAN_MONTHS = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
        7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
    ];

    public function generateFor(Letter $letter, ?CarbonInterface $date = null): string
    {
        $date ??= $letter->approved_at ?? now();
        $year = (int) $date->format('Y');
        $letterTypeId = $letter->letter_type_id;

        // firstOrCreate dapat bertabrakan saat dua proses bersamaan
        // membuat baris urutan baru — ulangi beberapa kali bila itu terjadi.
        $lastException = null;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                return DB::transaction(function () use ($letter, $date, $year, $letterTypeId) {
                    $sequence = LetterNumberSequence::query()->firstOrCreate(
                        ['year' => $year, 'letter_type_id' => $letterTypeId],
                        ['last_number' => 0]
                    );

                    $sequence = LetterNumberSequence::query()
                        ->whereKey($sequence->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $sequence->increment('last_number');
                    $sequence->refresh();

                    return $this->formatNumber($letter, (int) $sequence->last_number, $date);
                });
            } catch (QueryException $e) {
                $lastException = $e;

                // Kemungkinan unique violation saat pembuatan baris bersamaan: coba lagi.
                continue;
            }
        }

        throw $lastException ?? new \RuntimeException('Gagal membuat nomor surat.');
    }

    public function formatNumber(Letter $letter, int $sequenceNumber, CarbonInterface $date): string
    {
        $format = Setting::getValue('letter_number_format') ?: self::DEFAULT_FORMAT;

        return strtr($format, [
            '{urut}' => str_pad((string) $sequenceNumber, 3, '0', STR_PAD_LEFT),
            '{kode_jenis}' => (string) ($letter->letterType?->code ?? ''),
            '{kode_org}' => (string) ($letter->organization?->code ?? ''),
            '{bulan_romawi}' => self::romanMonth((int) $date->format('n')),
            '{tahun}' => $date->format('Y'),
        ]);
    }

    public static function romanMonth(int $month): string
    {
        return self::ROMAN_MONTHS[$month] ?? (string) $month;
    }
}
