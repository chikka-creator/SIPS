<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'school_name' => 'SMKN 1 Surabaya',
            'school_address' => '(Diisi oleh admin)',
            'kop_surat_path' => null,
            'waka_name' => '(Diisi oleh admin)',
            'waka_nip' => null,
            'waka_signature_path' => null,
            'kepsek_name' => '(Diisi oleh admin)',
            'kepsek_nip' => null,
            'kepsek_signature_path' => null,
            // Format dikonfirmasi pemilik proyek: default brief §6.
            'letter_number_format' => '{urut}/{kode_jenis}/{kode_org}/{bulan_romawi}/{tahun}',
        ];

        foreach ($settings as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
