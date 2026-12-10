<?php

namespace Tests\Feature;

use App\Enums\LetterStatus;
use App\Enums\OrganizationPosition;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LetterArchiveTest extends TestCase
{
    use RefreshDatabase;

    private Organization $osisOrg;

    private Organization $basketOrg;

    private LetterType $izinType;

    private LetterType $danaType;

    private User $osisUser;

    private User $pembinaBasket;

    private User $waka;

    protected function setUp(): void
    {
        parent::setUp();

        $this->osisOrg = Organization::factory()->osis(['code' => 'OSIS'])->create();
        $this->basketOrg = Organization::factory()->ekskul(['name' => 'Ekskul Basket', 'code' => 'BSK'])->create();
        $this->izinType = LetterType::factory()->create(['name' => 'Surat Izin Kegiatan', 'code' => 'IZN']);
        $this->danaType = LetterType::factory()->create(['name' => 'Surat Permohonan Dana', 'code' => 'DANA']);

        $this->osisUser = User::factory()->osis()->create();
        $this->osisUser->organizations()->attach($this->osisOrg, ['position' => OrganizationPosition::Pengurus->value]);

        $this->pembinaBasket = User::factory()->pembinaEkskul()->create();
        $this->pembinaBasket->organizations()->attach($this->basketOrg, ['position' => OrganizationPosition::Pembina->value]);

        $this->waka = User::factory()->wakaKesiswaan()->create();
    }

    private function letter(string $title, Organization $org, LetterType $type, User $creator, LetterStatus $status, string $createdAt): Letter
    {
        $letter = Letter::factory()->create([
            'title' => $title,
            'organization_id' => $org->id,
            'letter_type_id' => $type->id,
            'created_by' => $creator->id,
            'status' => $status,
        ]);

        $letter->forceFill(['created_at' => $createdAt])->saveQuietly();

        return $letter;
    }

    public function test_waka_can_filter_archive_by_org_type_status_search_and_date(): void
    {
        $this->letter('Lomba Basket Kota', $this->basketOrg, $this->izinType, $this->pembinaBasket, LetterStatus::Disetujui, '2026-11-01 09:00:00');
        $this->letter('Latihan Rutin Basket', $this->basketOrg, $this->izinType, $this->pembinaBasket, LetterStatus::Draft, '2026-11-02 09:00:00');
        $this->letter('Bakti Sosial OSIS', $this->osisOrg, $this->izinType, $this->osisUser, LetterStatus::Disetujui, '2026-10-01 09:00:00');
        $this->letter('Permohonan Dana Basket', $this->basketOrg, $this->danaType, $this->pembinaBasket, LetterStatus::Disetujui, '2026-12-01 09:00:00');

        // Filter organisasi saja
        $this->actingAs($this->waka)
            ->get(route('letters.index', ['organization_id' => $this->basketOrg->id]))
            ->assertOk()
            ->assertSee('Lomba Basket Kota')
            ->assertDontSee('Bakti Sosial OSIS');

        // Kombinasi organisasi + jenis + status + rentang tanggal
        $this->actingAs($this->waka)
            ->get(route('letters.index', [
                'organization_id' => $this->basketOrg->id,
                'letter_type_id' => $this->izinType->id,
                'status' => 'disetujui',
                'date_from' => '2026-10-15',
                'date_to' => '2026-11-30',
            ]))
            ->assertOk()
            ->assertSee('Lomba Basket Kota')
            ->assertDontSee('Latihan Rutin Basket')
            ->assertDontSee('Permohonan Dana Basket');

        // Pencarian judul
        $this->actingAs($this->waka)
            ->get(route('letters.index', ['q' => 'Bakti Sosial']))
            ->assertOk()
            ->assertSee('Bakti Sosial OSIS')
            ->assertDontSee('Lomba Basket Kota');
    }

    public function test_archive_filters_never_widen_visibility(): void
    {
        $this->letter('Surat Rahasia Basket', $this->basketOrg, $this->izinType, $this->pembinaBasket, LetterStatus::Disetujui, '2026-11-01 09:00:00');
        $this->letter('Surat OSIS Terbuka', $this->osisOrg, $this->izinType, $this->osisUser, LetterStatus::Disetujui, '2026-11-01 09:00:00');

        // OSIS memfilter organisasi lain: tetap hanya yang terlihat.
        $this->actingAs($this->osisUser)
            ->get(route('letters.index', ['organization_id' => $this->basketOrg->id]))
            ->assertOk()
            ->assertDontSee('Surat Rahasia Basket')
            ->assertDontSee('Surat OSIS Terbuka');
    }

    public function test_csv_export_respects_filters_and_visibility(): void
    {
        $this->letter('Ekspor Basket Disetujui', $this->basketOrg, $this->izinType, $this->pembinaBasket, LetterStatus::Disetujui, '2026-11-01 09:00:00');
        $this->letter('Ekspor Basket Draft', $this->basketOrg, $this->izinType, $this->pembinaBasket, LetterStatus::Draft, '2026-11-02 09:00:00');
        $this->letter('Ekspor OSIS Disetujui', $this->osisOrg, $this->izinType, $this->osisUser, LetterStatus::Disetujui, '2026-11-03 09:00:00');

        // Waka ekspor terfilter status: hanya yang disetujui, semua organisasi.
        $response = $this->actingAs($this->waka)->get(route('letters.export', ['status' => 'disetujui']));
        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Nomor Surat', $csv);
        $this->assertStringContainsString('Ekspor Basket Disetujui', $csv);
        $this->assertStringContainsString('Ekspor OSIS Disetujui', $csv);
        $this->assertStringNotContainsString('Ekspor Basket Draft', $csv);

        // OSIS ekspor tanpa filter: hanya milik organisasinya.
        $response = $this->actingAs($this->osisUser)->get(route('letters.export'));
        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Ekspor OSIS Disetujui', $csv);
        $this->assertStringNotContainsString('Ekspor Basket Disetujui', $csv);
    }

    public function test_guest_cannot_export(): void
    {
        $this->get(route('letters.export'))->assertRedirect('/login');
    }
}
