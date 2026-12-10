<?php

namespace Tests\Feature;

use App\Enums\LetterMode;
use App\Enums\LetterStatus;
use App\Enums\OrganizationPosition;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PdfPrintingTest extends TestCase
{
    use RefreshDatabase;

    private Organization $osisOrg;

    private Organization $basketOrg;

    private LetterType $plainType;

    private LetterType $principalType;

    private User $osisUser;

    private User $pembinaOsis;

    private User $pembinaBasket;

    private User $waka;

    private User $kepsek;

    private User $otherKepsek;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->osisOrg = Organization::factory()->osis(['code' => 'OSIS'])->create();
        $this->basketOrg = Organization::factory()->ekskul(['name' => 'Ekskul Basket', 'code' => 'BSK'])->create();

        $this->plainType = LetterType::factory()->create([
            'name' => 'Surat Izin Kegiatan',
            'code' => 'IZN',
            'template_view' => 'letters.templates.izin-kegiatan',
            'requires_principal' => false,
        ]);

        $this->principalType = LetterType::factory()->create([
            'name' => 'Surat Permohonan Dana',
            'code' => 'DANA',
            'template_view' => 'letters.templates.permohonan-dana',
            'requires_principal' => true,
        ]);

        $this->osisUser = User::factory()->osis()->create();
        $this->osisUser->organizations()->attach($this->osisOrg, ['position' => OrganizationPosition::Pengurus->value]);

        $this->pembinaOsis = User::factory()->pembinaOsis()->create();
        $this->pembinaOsis->organizations()->attach($this->osisOrg, ['position' => OrganizationPosition::Pembina->value]);

        $this->pembinaBasket = User::factory()->pembinaEkskul()->create();
        $this->pembinaBasket->organizations()->attach($this->basketOrg, ['position' => OrganizationPosition::Pembina->value]);

        $this->waka = User::factory()->wakaKesiswaan()->create();
        $this->kepsek = User::factory()->kepalaSekolah()->create();
        $this->otherKepsek = User::factory()->kepalaSekolah()->create();
        $this->admin = User::factory()->admin()->create();
    }

    private function approvedLetter(array $overrides = []): Letter
    {
        return Letter::factory()->create(array_merge([
            'organization_id' => $this->basketOrg->id,
            'letter_type_id' => $this->plainType->id,
            'created_by' => $this->pembinaBasket->id,
            'mode' => LetterMode::Form,
            'status' => LetterStatus::Disetujui,
            'letter_number' => '001/IZN/BSK/XII/2026',
            'approved_at' => now(),
            'approved_by' => $this->waka->id,
        ], $overrides));
    }

    public function test_creator_and_waka_can_download_approved_pdf(): void
    {
        $letter = $this->approvedLetter();

        foreach ([$this->pembinaBasket, $this->waka] as $user) {
            $response = $this->actingAs($user)->get(route('letters.pdf', $letter));

            $response->assertOk();
            $response->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $response->getContent());
            $this->assertStringContainsString('001-IZN-BSK-XII-2026.pdf', $response->headers->get('content-disposition'));
        }
    }

    public function test_pdf_cannot_be_downloaded_before_final_approval(): void
    {
        $letter = $this->approvedLetter([
            'status' => LetterStatus::DiajukanKeWaka,
            'letter_number' => null,
            'approved_at' => null,
            'approved_by' => null,
        ]);

        $this->actingAs($this->pembinaBasket)->get(route('letters.pdf', $letter))->assertForbidden();
        $this->actingAs($this->waka)->get(route('letters.pdf', $letter))->assertForbidden();
    }

    public function test_only_final_approving_kepsek_can_download_principal_letter(): void
    {
        $letter = $this->approvedLetter([
            'letter_type_id' => $this->principalType->id,
            'letter_number' => '001/DANA/BSK/XII/2026',
            'approved_by' => $this->kepsek->id,
        ]);

        $this->actingAs($this->kepsek)->get(route('letters.pdf', $letter))->assertOk();
        $this->actingAs($this->otherKepsek)->get(route('letters.pdf', $letter))->assertForbidden();
    }

    public function test_kepsek_who_did_not_give_final_acc_cannot_download(): void
    {
        $letter = $this->approvedLetter(); // approved_by = Waka

        $this->actingAs($this->kepsek)->get(route('letters.pdf', $letter))->assertForbidden();
    }

    public function test_non_creator_pembina_and_admin_cannot_download_pdf(): void
    {
        $letter = $this->approvedLetter([
            'organization_id' => $this->osisOrg->id,
            'created_by' => $this->osisUser->id,
            'letter_number' => '001/IZN/OSIS/XII/2026',
        ]);

        // Pembina OSIS bisa melihat detail, tetapi bukan pembuat & bukan Waka.
        $this->actingAs($this->pembinaOsis)->get(route('letters.pdf', $letter))->assertForbidden();
        $this->actingAs($this->admin)->get(route('letters.pdf', $letter))->assertForbidden();
        $this->actingAs($this->osisUser)->get(route('letters.pdf', $letter))->assertOk();
    }

    public function test_waka_print_marks_letter_as_printed_and_returns_pdf(): void
    {
        $letter = $this->approvedLetter();

        $response = $this->actingAs($this->waka)->post(route('letters.print', $letter));

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $letter->refresh();
        $this->assertSame(LetterStatus::Dicetak, $letter->status);
        $this->assertNotNull($letter->printed_at);

        $this->assertDatabaseHas('letter_approvals', [
            'letter_id' => $letter->id,
            'actor_id' => $this->waka->id,
            'action' => 'print',
            'from_status' => 'disetujui',
            'to_status' => 'dicetak',
        ]);

        // Setelah dicetak, PDF tetap dapat diunduh ulang oleh yang berhak.
        $this->actingAs($this->pembinaBasket)->get(route('letters.pdf', $letter))->assertOk();
    }

    public function test_print_requires_waka_and_approved_status(): void
    {
        $letter = $this->approvedLetter();

        $this->actingAs($this->pembinaBasket)->post(route('letters.print', $letter))->assertForbidden();
        $this->assertSame(LetterStatus::Disetujui, $letter->refresh()->status);

        $this->actingAs($this->waka)->post(route('letters.print', $letter))->assertOk();
        $this->assertSame(LetterStatus::Dicetak, $letter->refresh()->status);

        // Cetak kedua ditolak policy (status sudah dicetak).
        $this->actingAs($this->waka)->post(route('letters.print', $letter))->assertForbidden();
    }

    public function test_upload_mode_letter_has_no_generated_pdf(): void
    {
        $letter = $this->approvedLetter([
            'mode' => LetterMode::Upload,
            'content' => null,
            'file_path' => 'letters/contoh.pdf',
        ]);

        $this->actingAs($this->pembinaBasket)
            ->get(route('letters.pdf', $letter))
            ->assertStatus(422);
    }
}
