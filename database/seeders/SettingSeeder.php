<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class SettingSeeder extends Seeder
{
    /**
     * firstOrCreate (bukan updateOrCreate) agar file kop/tanda tangan
     * yang sudah diunggah admin lewat halaman Pengaturan tidak tertimpa
     * placeholder saat seeder dijalankan ulang.
     */
    public function run(): void
    {
        $settings = [
            'school_name' => 'SMKN 1 Surabaya',
            'school_address' => '(Diisi oleh admin)',
            'kop_surat_path' => $this->placeholderPath('kop-surat.png', 'kop-surat-placeholder.png'),
            'waka_name' => '(Diisi oleh admin)',
            'waka_nip' => null,
            'waka_signature_path' => $this->placeholderPath('tanda-tangan.png', 'tanda-tangan-placeholder.png'),
            'kepsek_name' => '(Diisi oleh admin)',
            'kepsek_nip' => null,
            'kepsek_signature_path' => $this->placeholderPath('tanda-tangan.png', 'tanda-tangan-placeholder.png'),
            // Format dikonfirmasi pemilik proyek: default brief §6.
            'letter_number_format' => '{urut}/{kode_jenis}/{kode_org}/{bulan_romawi}/{tahun}',
        ];

        foreach ($settings as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    /**
     * Salin gambar placeholder dari resources/placeholders ke disk public
     * (folder settings/) bila belum ada, lalu kembalikan path relatifnya.
     */
    private function placeholderPath(string $source, string $dest): string
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory('settings');

        $relative = "settings/{$dest}";

        if (! $disk->exists($relative)) {
            $sourcePath = resource_path("placeholders/{$source}");

            if (is_file($sourcePath)) {
                $disk->put($relative, file_get_contents($sourcePath));
            }
        }

        return $relative;
    }
}
