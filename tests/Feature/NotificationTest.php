<?php

namespace Tests\Feature;

use App\Enums\LetterStatus;
use App\Enums\OrganizationPosition;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\LetterWorkflowNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private Organization $osisOrg;

    private Organization $basketOrg;

    private LetterType $type;

    private User $osisUser;

    private User $pembinaOsis;

    private User $pembinaBasket;

    private User $waka;

    protected function setUp(): void
    {
        parent::setUp();

        $this->osisOrg = Organization::factory()->osis(['code' => 'OSIS'])->create();
        $this->basketOrg = Organization::factory()->ekskul(['name' => 'Ekskul Basket', 'code' => 'BSK'])->create();
        $this->type = LetterType::factory()->create(['name' => 'Surat Izin Kegiatan', 'code' => 'IZN']);

        $this->osisUser = User::factory()->osis()->create();
        $this->osisUser->organizations()->attach($this->osisOrg, ['position' => OrganizationPosition::Pengurus->value]);

        $this->pembinaOsis = User::factory()->pembinaOsis()->create();
        $this->pembinaOsis->organizations()->attach($this->osisOrg, ['position' => OrganizationPosition::Pembina->value]);

        $this->pembinaBasket = User::factory()->pembinaEkskul()->create();
        $this->pembinaBasket->organizations()->attach($this->basketOrg, ['position' => OrganizationPosition::Pembina->value]);

        $this->waka = User::factory()->wakaKesiswaan()->create();
    }

    private function makeLetter(LetterStatus $status = LetterStatus::Draft): Letter
    {
        return Letter::factory()->create([
            'organization_id' => $this->osisOrg->id,
            'letter_type_id' => $this->type->id,
            'created_by' => $this->osisUser->id,
            'status' => $status,
            'title' => 'Pensi Akhir Tahun',
        ]);
    }

    public function test_workflow_notification_open_link_works_for_recipient_and_marks_read(): void
    {
        $letter = $this->makeLetter();

        $this->actingAs($this->osisUser)->post(route('letters.submit', $letter))->assertRedirect();

        $notification = $this->pembinaOsis->notifications()->firstOrFail();

        // Payload hanya letter_id + event + pesan — tidak ada URL absolut.
        $this->assertSame($letter->id, $notification->data['letter_id']);
        $this->assertSame('submitted', $notification->data['event']);
        $this->assertArrayNotHasKey('url', $notification->data);
        $this->assertStringContainsString('diajukan ke Pembina OSIS', $notification->data['message']);

        // Penerima melihat tombol Buka surat; klik menandai dibaca & membuka surat (200).
        $this->actingAs($this->pembinaOsis)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Buka surat');

        $this->actingAs($this->pembinaOsis)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('letters.show', $letter));

        $this->assertNotNull($notification->refresh()->read_at);

        $this->actingAs($this->pembinaOsis)
            ->get(route('letters.show', $letter))
            ->assertOk();
    }

    public function test_old_notification_payload_with_stored_url_still_opens_current_host(): void
    {
        $letter = $this->makeLetter(LetterStatus::DiajukanKeWaka);

        // Simulasi baris lama dari seed: data masih mengandung "url" absolut.
        $this->pembinaBasket->notify(new LetterWorkflowNotification(
            letterId: $letter->id,
            letterTitle: $letter->title,
            message: 'Notifikasi lama.',
            status: $letter->status->value,
            event: 'submitted',
        ));

        $notification = $this->pembinaBasket->notifications()->firstOrFail();
        $notification->forceFill([
            'data' => array_merge($notification->data, ['url' => 'http://localhost/letters/'.$letter->id]),
        ])->saveQuietly();

        // Organisasi basket tidak berhak atas surat OSIS ini: tombol tidak tampil.
        $this->actingAs($this->pembinaBasket)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('Buka surat')
            ->assertSee('Surat ini sudah dihapus atau Anda tidak punya akses.');

        // Waka menerima notifikasi sejenis: klik membuka surat di host yang sedang dipakai (bukan url tersimpan).
        $letter2 = $this->makeLetter(LetterStatus::DiajukanKeWaka);
        $this->waka->notify(new LetterWorkflowNotification(
            letterId: $letter2->id,
            letterTitle: $letter2->title,
            message: 'Notifikasi lama.',
            status: $letter2->status->value,
            event: 'submitted',
        ));

        $wakaNotification = $this->waka->notifications()->firstOrFail();
        $wakaNotification->forceFill([
            'data' => array_merge($wakaNotification->data, ['url' => 'http://localhost/letters/'.$letter2->id]),
        ])->saveQuietly();

        $this->actingAs($this->waka)
            ->post(route('notifications.read', $wakaNotification->id))
            ->assertRedirect(route('letters.show', $letter2));
    }

    public function test_notification_for_deleted_letter_shows_no_open_button_and_click_is_safe(): void
    {
        $letter = $this->makeLetter(LetterStatus::DiajukanKeWaka);

        $this->waka->notify(new LetterWorkflowNotification(
            letterId: $letter->id,
            letterTitle: $letter->title,
            message: 'Surat menunggu Waka.',
            status: $letter->status->value,
            event: 'submitted',
        ));

        $notification = $this->waka->notifications()->firstOrFail();

        $letter->delete();

        $this->actingAs($this->waka)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('Buka surat')
            ->assertSee('Surat ini sudah dihapus atau Anda tidak punya akses.');

        $this->actingAs($this->waka)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($notification->refresh()->read_at);
    }

    public function test_non_owner_gets_403_on_letter_not_404(): void
    {
        $letter = $this->makeLetter(LetterStatus::DiajukanKePembina);

        $this->actingAs($this->pembinaBasket)
            ->get(route('letters.show', $letter))
            ->assertForbidden();
    }

    public function test_revise_notification_goes_to_creator_with_revised_event_not_waiting_message(): void
    {
        $letter = $this->makeLetter(LetterStatus::DiajukanKePembina);

        $this->actingAs($this->pembinaOsis)
            ->post(route('letters.revise', $letter), ['note' => 'Lengkapi rundown.'])
            ->assertRedirect();

        $notification = $this->osisUser->notifications()->firstOrFail();

        $this->assertSame('revised', $notification->data['event']);
        $this->assertStringContainsString('diminta revisi', $notification->data['message']);
        $this->assertStringNotContainsString('menunggu tindakan Anda', $notification->data['message']);

        // Klik dari OSIS membuka suratnya sendiri dengan sukses.
        $this->actingAs($this->osisUser)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('letters.show', $letter));
    }

    public function test_approve_notification_goes_to_creator_with_approved_event(): void
    {
        $letter = $this->makeLetter(LetterStatus::DiajukanKeWaka);

        $this->actingAs($this->waka)
            ->post(route('letters.approve', $letter))
            ->assertRedirect();

        $notification = $this->osisUser->notifications()->firstOrFail();

        $this->assertSame('approved', $notification->data['event']);
        $this->assertStringContainsString('telah disetujui', $notification->data['message']);
    }
}
