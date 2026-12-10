<?php

namespace Tests\Feature;

use App\Enums\LetterStatus;
use App\Enums\LetterStep;
use App\Enums\OrganizationPosition;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Organization $osisOrg;

    private Organization $basketOrg;

    private User $osisUser;

    private User $pembinaOsis;

    private User $pembinaBasket;

    private User $waka;

    private User $kepsek;

    private User $admin;

    private LetterType $plainType;

    private LetterType $principalType;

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
        $this->admin = User::factory()->admin()->create();
    }

    private function makeLetter(
        Organization $organization,
        User $creator,
        LetterStatus $status = LetterStatus::Draft,
        ?LetterType $type = null,
    ): Letter {
        return Letter::factory()->create([
            'organization_id' => $organization->id,
            'letter_type_id' => ($type ?? $this->plainType)->id,
            'created_by' => $creator->id,
            'status' => $status,
        ]);
    }

    private function payloadFor(Organization $organization, LetterType $type): array
    {
        return [
            'mode' => 'form',
            'organization_id' => $organization->id,
            'letter_type_id' => $type->id,
            'title' => 'Kegiatan Bakti Sosial',
            'activity_date_start' => '2026-12-20',
            'activity_date_end' => '2026-12-20',
            'location' => 'Aula Sekolah',
            'content' => [
                'description' => 'Kegiatan bakti sosial tahunan.',
                'person_in_charge' => 'Ketua Pelaksana',
            ],
        ];
    }

    // ---------- Pembuatan surat (mode form) ----------

    public function test_osis_can_create_draft_for_own_organization(): void
    {
        $this->actingAs($this->osisUser)
            ->post(route('letters.store'), $this->payloadFor($this->osisOrg, $this->plainType))
            ->assertRedirect();

        $this->assertDatabaseHas('letters', [
            'title' => 'Kegiatan Bakti Sosial',
            'organization_id' => $this->osisOrg->id,
            'created_by' => $this->osisUser->id,
            'status' => LetterStatus::Draft->value,
            'mode' => 'form',
        ]);
    }

    public function test_osis_cannot_create_letter_for_ekskul_organization(): void
    {
        $this->actingAs($this->osisUser)
            ->post(route('letters.store'), $this->payloadFor($this->basketOrg, $this->plainType))
            ->assertForbidden();
    }

    public function test_pembina_ekskul_can_create_draft_for_guided_ekskul(): void
    {
        $this->actingAs($this->pembinaBasket)
            ->post(route('letters.store'), $this->payloadFor($this->basketOrg, $this->plainType))
            ->assertRedirect();

        $this->assertDatabaseHas('letters', [
            'organization_id' => $this->basketOrg->id,
            'created_by' => $this->pembinaBasket->id,
        ]);
    }

    public function test_waka_cannot_create_letter(): void
    {
        $this->actingAs($this->waka)
            ->post(route('letters.store'), $this->payloadFor($this->basketOrg, $this->plainType))
            ->assertForbidden();
    }

    public function test_letter_creation_requires_description(): void
    {
        $payload = $this->payloadFor($this->osisOrg, $this->plainType);
        $payload['content']['description'] = '';

        $this->actingAs($this->osisUser)
            ->post(route('letters.store'), $payload)
            ->assertSessionHasErrors('content.description');
    }

    public function test_creator_can_edit_draft_but_not_approved_letter(): void
    {
        $draft = $this->makeLetter($this->osisOrg, $this->osisUser);
        $approved = $this->makeLetter($this->osisOrg, $this->osisUser, LetterStatus::Disetujui);

        $this->actingAs($this->osisUser)->get(route('letters.edit', $draft))->assertOk();

        $payload = $this->payloadFor($this->osisOrg, $this->plainType);
        $payload['title'] = 'Judul Baru Draft';

        $this->actingAs($this->osisUser)
            ->put(route('letters.update', $draft), $payload)
            ->assertRedirect(route('letters.show', $draft));

        $this->assertDatabaseHas('letters', ['id' => $draft->id, 'title' => 'Judul Baru Draft']);

        $this->actingAs($this->osisUser)->get(route('letters.edit', $approved))->assertForbidden();

        $this->actingAs($this->osisUser)
            ->put(route('letters.update', $approved), $payload)
            ->assertForbidden();
    }

    public function test_creator_can_delete_draft_letter(): void
    {
        $draft = $this->makeLetter($this->osisOrg, $this->osisUser);

        $this->actingAs($this->osisUser)
            ->delete(route('letters.destroy', $draft))
            ->assertRedirect(route('letters.index'));

        $this->assertSoftDeleted('letters', ['id' => $draft->id]);
    }

    public function test_preview_renders_template_and_is_access_controlled(): void
    {
        $letter = $this->makeLetter($this->osisOrg, $this->osisUser);

        $this->actingAs($this->osisUser)
            ->get(route('letters.preview', $letter))
            ->assertOk()
            ->assertSee('Surat Izin Kegiatan');

        $this->actingAs($this->pembinaBasket)
            ->get(route('letters.preview', $letter))
            ->assertForbidden();
    }

    // ---------- Alur OSIS ----------

    public function test_create_with_intent_submit_submits_immediately(): void
    {
        $payload = $this->payloadFor($this->osisOrg, $this->plainType);
        $payload['intent'] = 'submit';

        $this->actingAs($this->osisUser)
            ->post(route('letters.store'), $payload)
            ->assertRedirect();

        $letter = Letter::query()->where('title', 'Kegiatan Bakti Sosial')->firstOrFail();
        $this->assertSame(LetterStatus::DiajukanKePembina, $letter->status);
    }

    public function test_update_with_intent_submit_resubmits_revisi_letter(): void
    {
        $letter = $this->makeLetter($this->osisOrg, $this->osisUser, LetterStatus::Revisi);

        $payload = $this->payloadFor($this->osisOrg, $this->plainType);
        $payload['intent'] = 'submit';

        $this->actingAs($this->osisUser)
            ->put(route('letters.update', $letter), $payload)
            ->assertRedirect(route('letters.show', $letter));

        $this->assertSame(LetterStatus::DiajukanKePembina, $letter->refresh()->status);
    }

    public function test_osis_submit_goes_to_pembina_and_notifies_them(): void
    {
        $letter = $this->makeLetter($this->osisOrg, $this->osisUser);

        $this->actingAs($this->osisUser)
            ->post(route('letters.submit', $letter))
            ->assertRedirect(route('letters.show', $letter));

        $letter->refresh();
        $this->assertSame(LetterStatus::DiajukanKePembina, $letter->status);
        $this->assertSame(LetterStep::Pembina, $letter->current_step);
        $this->assertNotNull($letter->submitted_at);

        $this->assertDatabaseHas('letter_approvals', [
            'letter_id' => $letter->id,
            'actor_id' => $this->osisUser->id,
            'action' => 'submit',
            'from_status' => 'draft',
            'to_status' => 'diajukan_ke_pembina',
        ]);

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $this->pembinaOsis->id,
        ]);
    }

    public function test_pembina_forward_goes_to_waka(): void
    {
        $letter = $this->makeLetter($this->osisOrg, $this->osisUser, LetterStatus::DiajukanKePembina);

        $this->actingAs($this->pembinaOsis)
            ->post(route('letters.forward', $letter), ['note' => 'Sudah diperiksa.'])
            ->assertRedirect(route('letters.show', $letter));

        $letter->refresh();
        $this->assertSame(LetterStatus::DiajukanKeWaka, $letter->status);
        $this->assertSame(LetterStep::Waka, $letter->current_step);

        $this->assertDatabaseHas('letter_approvals', [
            'letter_id' => $letter->id,
            'actor_id' => $this->pembinaOsis->id,
            'action' => 'forward',
            'note' => 'Sudah diperiksa.',
        ]);

        $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->waka->id]);
    }

    public function test_osis_cannot_forward_own_letter(): void
    {
        $letter = $this->makeLetter($this->osisOrg, $this->osisUser, LetterStatus::DiajukanKePembina);

        $this->actingAs($this->osisUser)
            ->post(route('letters.forward', $letter))
            ->assertForbidden();

        $this->assertSame(LetterStatus::DiajukanKePembina, $letter->refresh()->status);
    }

    public function test_waka_cannot_approve_before_pembina_forwards(): void
    {
        $letter = $this->makeLetter($this->osisOrg, $this->osisUser, LetterStatus::DiajukanKePembina);
        $approvalsBefore = $letter->approvals()->count();

        $this->actingAs($this->waka)
            ->post(route('letters.approve', $letter))
            ->assertForbidden();

        $this->assertSame(LetterStatus::DiajukanKePembina, $letter->refresh()->status);
        $this->assertSame($approvalsBefore, $letter->approvals()->count());
    }

    // ---------- Alur Ekskul & ACC kondisional Kepala Sekolah ----------

    public function test_ekskul_submit_goes_directly_to_waka(): void
    {
        $letter = $this->makeLetter($this->basketOrg, $this->pembinaBasket);

        $this->actingAs($this->pembinaBasket)
            ->post(route('letters.submit', $letter))
            ->assertRedirect(route('letters.show', $letter));

        $letter->refresh();
        $this->assertSame(LetterStatus::DiajukanKeWaka, $letter->status);
        $this->assertSame(LetterStep::Waka, $letter->current_step);
    }

    public function test_waka_approve_is_final_when_letter_type_does_not_require_principal(): void
    {
        $letter = $this->makeLetter($this->basketOrg, $this->pembinaBasket, LetterStatus::DiajukanKeWaka, $this->plainType);

        $this->actingAs($this->waka)
            ->post(route('letters.approve', $letter))
            ->assertRedirect(route('letters.show', $letter));

        $letter->refresh();
        $this->assertSame(LetterStatus::Disetujui, $letter->status);
        $this->assertNull($letter->current_step);
        $this->assertSame($this->waka->id, $letter->approved_by);
        $this->assertNotNull($letter->approved_at);
        // Nomor surat diterbitkan saat ACC final (Fase 3).
        $this->assertNotNull($letter->letter_number);
        $this->assertMatchesRegularExpression('#^\d{3}/IZN/BSK/[IVX]+/\d{4}$#', $letter->letter_number);

        $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->pembinaBasket->id]);
    }

    public function test_waka_approve_forwards_to_kepsek_when_letter_type_requires_principal(): void
    {
        $letter = $this->makeLetter($this->basketOrg, $this->pembinaBasket, LetterStatus::DiajukanKeWaka, $this->principalType);

        $this->actingAs($this->waka)
            ->post(route('letters.approve', $letter))
            ->assertRedirect();

        $letter->refresh();
        $this->assertSame(LetterStatus::DiajukanKeKepsek, $letter->status);
        $this->assertSame(LetterStep::Kepsek, $letter->current_step);
        $this->assertNull($letter->approved_at);
        $this->assertNull($letter->approved_by);
        // ACC Waka di sini baru meneruskan — nomor belum diterbitkan.
        $this->assertNull($letter->letter_number);

        $this->assertDatabaseHas('letter_approvals', [
            'letter_id' => $letter->id,
            'actor_id' => $this->waka->id,
            'action' => 'forward',
            'to_status' => 'diajukan_ke_kepsek',
        ]);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->kepsek->id]);

        // Kepala Sekolah memberi ACC final.
        $this->actingAs($this->kepsek)
            ->post(route('letters.approve', $letter))
            ->assertRedirect();

        $letter->refresh();
        $this->assertSame(LetterStatus::Disetujui, $letter->status);
        $this->assertSame($this->kepsek->id, $letter->approved_by);
        $this->assertNotNull($letter->approved_at);
        $this->assertMatchesRegularExpression('#^\d{3}/DANA/BSK/[IVX]+/\d{4}$#', $letter->letter_number);
    }

    public function test_kepsek_cannot_approve_before_waka(): void
    {
        $letter = $this->makeLetter($this->basketOrg, $this->pembinaBasket, LetterStatus::DiajukanKeWaka, $this->principalType);

        $this->actingAs($this->kepsek)
            ->post(route('letters.approve', $letter))
            ->assertForbidden();

        $this->assertSame(LetterStatus::DiajukanKeWaka, $letter->refresh()->status);
    }

    // ---------- Revisi / tolak & pengajuan ulang ----------

    public function test_revise_requires_note_and_records_it(): void
    {
        $letter = $this->makeLetter($this->osisOrg, $this->osisUser, LetterStatus::DiajukanKePembina);

        $this->actingAs($this->pembinaOsis)
            ->post(route('letters.revise', $letter), ['note' => ''])
            ->assertSessionHasErrors('note');

        $this->assertSame(LetterStatus::DiajukanKePembina, $letter->refresh()->status);

        $this->actingAs($this->pembinaOsis)
            ->post(route('letters.revise', $letter), ['note' => 'Perbaiki deskripsi kegiatan.'])
            ->assertRedirect();

        $letter->refresh();
        $this->assertSame(LetterStatus::Revisi, $letter->status);
        $this->assertNull($letter->current_step);

        $this->assertDatabaseHas('letter_approvals', [
            'letter_id' => $letter->id,
            'action' => 'revise',
            'note' => 'Perbaiki deskripsi kegiatan.',
        ]);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->osisUser->id]);
    }

    public function test_resubmit_from_revisi_returns_to_start_of_path_and_keeps_history(): void
    {
        $letter = $this->makeLetter($this->osisOrg, $this->osisUser, LetterStatus::DiajukanKePembina);

        $this->actingAs($this->pembinaOsis)
            ->post(route('letters.revise', $letter), ['note' => 'Lengkapi peserta.'])
            ->assertRedirect();

        $payload = $this->payloadFor($this->osisOrg, $this->plainType);
        $payload['content']['participants'] = '40 siswa';
        $this->actingAs($this->osisUser)
            ->put(route('letters.update', $letter), $payload)
            ->assertRedirect();

        $this->actingAs($this->osisUser)
            ->post(route('letters.submit', $letter))
            ->assertRedirect();

        $letter->refresh();
        // Surat OSIS dari Waka sekalipun selalu kembali ke Pembina dulu.
        $this->assertSame(LetterStatus::DiajukanKePembina, $letter->status);
        $this->assertSame(LetterStep::Pembina, $letter->current_step);

        $this->assertDatabaseHas('letter_approvals', [
            'letter_id' => $letter->id,
            'action' => 'resubmit',
            'from_status' => 'revisi',
            'to_status' => 'diajukan_ke_pembina',
        ]);
        $this->assertTrue($letter->approvals()->count() >= 2);
    }

    public function test_reject_by_kepsek_requires_note(): void
    {
        $letter = $this->makeLetter($this->basketOrg, $this->pembinaBasket, LetterStatus::DiajukanKeKepsek, $this->principalType);

        $this->actingAs($this->kepsek)
            ->post(route('letters.reject', $letter), ['note' => ''])
            ->assertSessionHasErrors('note');

        $this->actingAs($this->kepsek)
            ->post(route('letters.reject', $letter), ['note' => 'Anggaran belum dapat disetujui tahun ini.'])
            ->assertRedirect();

        $letter->refresh();
        $this->assertSame(LetterStatus::Ditolak, $letter->status);
        $this->assertNull($letter->current_step);
    }

    public function test_creator_cannot_submit_approved_letter(): void
    {
        $letter = $this->makeLetter($this->basketOrg, $this->pembinaBasket, LetterStatus::Disetujui);

        $this->actingAs($this->pembinaBasket)
            ->post(route('letters.submit', $letter))
            ->assertForbidden();

        $this->assertSame(LetterStatus::Disetujui, $letter->refresh()->status);
    }

    public function test_admin_cannot_perform_any_transition(): void
    {
        $atPembina = $this->makeLetter($this->osisOrg, $this->osisUser, LetterStatus::DiajukanKePembina);
        $atWaka = $this->makeLetter($this->basketOrg, $this->pembinaBasket, LetterStatus::DiajukanKeWaka);

        $this->actingAs($this->admin)->post(route('letters.forward', $atPembina))->assertForbidden();
        $this->actingAs($this->admin)->post(route('letters.approve', $atWaka))->assertForbidden();
        $this->actingAs($this->admin)->post(route('letters.revise', $atPembina), ['note' => 'x'])->assertForbidden();
        $this->actingAs($this->admin)->post(route('letters.reject', $atWaka), ['note' => 'x'])->assertForbidden();

        $this->assertSame(LetterStatus::DiajukanKePembina, $atPembina->refresh()->status);
        $this->assertSame(LetterStatus::DiajukanKeWaka, $atWaka->refresh()->status);
    }

    public function test_letter_detail_visibility_over_http(): void
    {
        $letter = $this->makeLetter($this->osisOrg, $this->osisUser);

        $this->actingAs($this->osisUser)->get(route('letters.show', $letter))->assertOk();
        $this->actingAs($this->pembinaOsis)->get(route('letters.show', $letter))->assertOk();
        $this->actingAs($this->waka)->get(route('letters.show', $letter))->assertOk();
        $this->actingAs($this->pembinaBasket)->get(route('letters.show', $letter))->assertForbidden();
    }
}
