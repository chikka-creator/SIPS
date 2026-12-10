<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\LetterType;
use App\Models\Organization;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_create_demo_data_for_each_role(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (UserRole::cases() as $role) {
            $this->assertTrue(
                User::query()->where('role', $role->value)->exists(),
                "Akun demo untuk role {$role->value} tidak ditemukan."
            );
        }

        $this->assertSame(3, Organization::query()->count());
        $this->assertSame(4, LetterType::query()->count());

        // Semua akun demo punya username untuk login alternatif.
        $this->assertSame(0, User::query()->whereNull('username')->count());

        // Jenis surat berflag Kepala Sekolah: Izin Kegiatan & Permohonan Dana.
        $this->assertSame(2, LetterType::query()->where('requires_principal', true)->count());
        $this->assertSame('settings/kop-surat-placeholder.png', Setting::getValue('kop_surat_path'));
        $this->assertSame('SMKN 1 Surabaya', Setting::getValue('school_name'));
        $this->assertSame(
            '{urut}/{kode_jenis}/{kode_org}/{bulan_romawi}/{tahun}',
            Setting::getValue('letter_number_format')
        );

        $pembinaEkskul = User::query()->where('role', UserRole::PembinaEkskul->value)->firstOrFail();
        $this->assertSame(2, $pembinaEkskul->organizations()->count());
    }

    public function test_seeders_are_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $counts = [
            User::query()->count(),
            Organization::query()->count(),
            LetterType::query()->count(),
        ];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($counts, [
            User::query()->count(),
            Organization::query()->count(),
            LetterType::query()->count(),
        ]);
    }
}
