<?php

namespace Database\Seeders;

use App\Models\LetterType;
use Illuminate\Database\Seeder;

class LetterTypeSeeder extends Seeder
{
    public function run(): void
    {
        // Template Blade per jenis surat dibuat pada Fase 2/3;
        // di sini baru nama view-nya yang didaftarkan.
        $types = [
            [
                'name' => 'Surat Izin Kegiatan',
                'code' => 'IZN',
                'requires_principal' => true,
                'template_view' => 'letters.templates.izin-kegiatan',
                'form_schema' => [
                    ['name' => 'description', 'label' => 'Deskripsi / Tujuan Kegiatan', 'type' => 'textarea'],
                    ['name' => 'participants', 'label' => 'Peserta / Jumlah Peserta', 'type' => 'text'],
                    ['name' => 'person_in_charge', 'label' => 'Penanggung Jawab', 'type' => 'text'],
                ],
            ],
            [
                'name' => 'Surat Permohonan Dana / Peminjaman Fasilitas',
                'code' => 'DANA',
                'requires_principal' => true,
                'template_view' => 'letters.templates.permohonan-dana',
                'form_schema' => [
                    ['name' => 'description', 'label' => 'Deskripsi Kebutuhan', 'type' => 'textarea'],
                    ['name' => 'amount', 'label' => 'Jumlah Anggaran (Rp)', 'type' => 'number'],
                    ['name' => 'person_in_charge', 'label' => 'Penanggung Jawab', 'type' => 'text'],
                ],
            ],
            [
                'name' => 'Surat Dispensasi Siswa',
                'code' => 'DISP',
                'requires_principal' => false,
                'template_view' => 'letters.templates.dispensasi-siswa',
                'form_schema' => [
                    ['name' => 'description', 'label' => 'Alasan Dispensasi', 'type' => 'textarea'],
                    ['name' => 'students', 'label' => 'Daftar Siswa (satu per baris)', 'type' => 'textarea'],
                    ['name' => 'person_in_charge', 'label' => 'Penanggung Jawab', 'type' => 'text'],
                ],
            ],
            [
                'name' => 'Surat Undangan / Pemberitahuan',
                'code' => 'UND',
                'requires_principal' => false,
                'template_view' => 'letters.templates.undangan-pemberitahuan',
                'form_schema' => [
                    ['name' => 'description', 'label' => 'Isi Pemberitahuan / Undangan', 'type' => 'textarea'],
                    ['name' => 'participants', 'label' => 'Peserta / Pihak yang Diundang', 'type' => 'text'],
                    ['name' => 'person_in_charge', 'label' => 'Penanggung Jawab', 'type' => 'text'],
                ],
            ],
        ];

        foreach ($types as $type) {
            LetterType::query()->updateOrCreate(
                ['code' => $type['code']],
                [...$type, 'is_active' => true]
            );
        }
    }
}
