<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(SettingSeeder::class);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'school_name' => 'SMKN 1 Surabaya',
            'school_address' => 'Jl. Contoh No. 1, Surabaya',
            'waka_name' => 'Waka Contoh',
            'waka_nip' => '123456789',
            'kepsek_name' => 'Kepsek Contoh',
            'kepsek_nip' => '987654321',
            'letter_number_format' => '{urut}/{kode_jenis}/{kode_org}/{bulan_romawi}/{tahun}',
        ], $overrides);
    }

    public function test_admin_and_waka_can_open_settings_page(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('Pengaturan Sekolah');

        $this->actingAs(User::factory()->wakaKesiswaan()->create())
            ->get(route('settings.edit'))
            ->assertOk();
    }

    public function test_osis_cannot_open_settings_page(): void
    {
        $this->actingAs(User::factory()->osis()->create())
            ->get(route('settings.edit'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('settings.edit'))->assertRedirect('/login');
    }

    public function test_admin_can_update_text_settings(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('settings.update'), $this->payload([
                'waka_name' => 'Dra. Waka Baru',
            ]))
            ->assertRedirect(route('settings.edit'));

        $this->assertSame('Dra. Waka Baru', Setting::getValue('waka_name'));
        $this->assertSame('Jl. Contoh No. 1, Surabaya', Setting::getValue('school_address'));
    }

    public function test_admin_can_upload_kop_and_signatures(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('settings.update'), $this->payload([
                'kop_surat' => UploadedFile::fake()->image('kop-asli.png'),
                'waka_signature' => UploadedFile::fake()->image('ttd-waka.png'),
                'kepsek_signature' => UploadedFile::fake()->image('ttd-kepsek.png'),
            ]))
            ->assertRedirect(route('settings.edit'));

        foreach (['kop_surat_path', 'waka_signature_path', 'kepsek_signature_path'] as $key) {
            $path = Setting::getValue($key);
            $this->assertNotEmpty($path, $key);
            $this->assertStringStartsWith('settings/', $path);
            $this->assertStringNotContainsString('placeholder', $path);
            Storage::disk('public')->assertExists($path);
        }
    }

    public function test_settings_reject_non_image_upload(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('settings.update'), $this->payload([
                'kop_surat' => UploadedFile::fake()->create('kop.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('kop_surat');
    }

    public function test_osis_cannot_update_settings(): void
    {
        $this->actingAs(User::factory()->osis()->create())
            ->put(route('settings.update'), $this->payload())
            ->assertForbidden();
    }

    public function test_seed_defaults_point_to_placeholder_images(): void
    {
        $this->assertSame('settings/kop-surat-placeholder.png', Setting::getValue('kop_surat_path'));
        $this->assertSame('settings/tanda-tangan-placeholder.png', Setting::getValue('waka_signature_path'));
        Storage::disk('public')->assertExists('settings/kop-surat-placeholder.png');
        Storage::disk('public')->assertExists('settings/tanda-tangan-placeholder.png');
    }
}
