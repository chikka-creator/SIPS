<?php

namespace Tests\Feature;

use App\Enums\LetterMode;
use App\Enums\LetterStatus;
use App\Enums\OrganizationPosition;
use App\Models\Letter;
use App\Models\LetterAttachment;
use App\Models\LetterType;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadLetterTest extends TestCase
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

        Storage::fake('local');

        $this->osisOrg = Organization::factory()->osis(['code' => 'OSIS'])->create();
        $this->basketOrg = Organization::factory()->ekskul(['name' => 'Ekskul Basket', 'code' => 'BSK'])->create();
        $this->type = LetterType::factory()->create(['name' => 'Surat Izin Kegiatan', 'code' => 'IZN', 'requires_principal' => false]);

        $this->osisUser = User::factory()->osis()->create();
        $this->osisUser->organizations()->attach($this->osisOrg, ['position' => OrganizationPosition::Pengurus->value]);

        $this->pembinaOsis = User::factory()->pembinaOsis()->create();
        $this->pembinaOsis->organizations()->attach($this->osisOrg, ['position' => OrganizationPosition::Pembina->value]);

        $this->pembinaBasket = User::factory()->pembinaEkskul()->create();
        $this->pembinaBasket->organizations()->attach($this->basketOrg, ['position' => OrganizationPosition::Pembina->value]);

        $this->waka = User::factory()->wakaKesiswaan()->create();
    }

    private function pdf(string $name = 'surat-kegiatan.pdf', int $kb = 100): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, 'application/pdf');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'mode' => 'upload',
            'organization_id' => $this->basketOrg->id,
            'letter_type_id' => $this->type->id,
            'title' => 'Izin Lomba Basket',
            'activity_date_start' => '2026-12-20',
            'activity_date_end' => '2026-12-20',
            'location' => 'GOR',
            'content' => [
                'description' => 'Ringkasan: izin mengikuti lomba basket antar sekolah.',
            ],
            'file' => $this->pdf(),
        ], $overrides);
    }

    public function test_pembina_ekskul_can_create_upload_letter_with_private_storage(): void
    {
        $this->actingAs($this->pembinaBasket)
            ->post(route('letters.store'), $this->payload())
            ->assertRedirect();

        $letter = Letter::query()->where('title', 'Izin Lomba Basket')->firstOrFail();

        $this->assertSame(LetterMode::Upload, $letter->mode);
        $this->assertSame(LetterStatus::Draft, $letter->status);
        $this->assertNotNull($letter->file_path);
        $this->assertStringStartsWith("letters/{$letter->id}/", $letter->file_path);
        Storage::disk('local')->assertExists($letter->file_path);
        $this->assertSame('Ringkasan: izin mengikuti lomba basket antar sekolah.', $letter->content['description']);
    }

    public function test_upload_letter_requires_file(): void
    {
        $payload = $this->payload();
        unset($payload['file']);

        $this->actingAs($this->pembinaBasket)
            ->post(route('letters.store'), $payload)
            ->assertSessionHasErrors('file');
    }

    public function test_upload_rejects_non_document_extensions(): void
    {
        $this->actingAs($this->pembinaBasket)
            ->post(route('letters.store'), $this->payload([
                'file' => UploadedFile::fake()->create('jahat.exe', 10, 'application/octet-stream'),
            ]))
            ->assertSessionHasErrors('file');

        $this->actingAs($this->pembinaBasket)
            ->post(route('letters.store'), $this->payload([
                'file' => UploadedFile::fake()->create('catatan.txt', 10, 'text/plain'),
            ]))
            ->assertSessionHasErrors('file');
    }

    public function test_upload_rejects_files_over_five_mb(): void
    {
        $this->actingAs($this->pembinaBasket)
            ->post(route('letters.store'), $this->payload([
                'file' => $this->pdf('besar.pdf', 6000),
            ]))
            ->assertSessionHasErrors('file');
    }

    public function test_docx_upload_is_accepted(): void
    {
        $docx = UploadedFile::fake()->create(
            'surat.docx',
            200,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        );

        $this->actingAs($this->pembinaBasket)
            ->post(route('letters.store'), $this->payload(['file' => $docx]))
            ->assertRedirect();

        $letter = Letter::query()->where('title', 'Izin Lomba Basket')->firstOrFail();
        $this->assertStringEndsWith('.docx', $letter->file_path);
    }

    public function test_uploaded_file_download_is_authorized_per_letter_visibility(): void
    {
        Storage::disk('local')->put('letters/99/surat-abc.pdf', 'isi-pdf-palsu');

        $letter = Letter::factory()->create([
            'organization_id' => $this->basketOrg->id,
            'created_by' => $this->pembinaBasket->id,
            'mode' => LetterMode::Upload,
            'content' => ['description' => 'Ringkasan'],
            'file_path' => 'letters/99/surat-abc.pdf',
            'status' => LetterStatus::Draft,
        ]);

        $this->actingAs($this->pembinaBasket)
            ->get(route('letters.file.download', $letter))
            ->assertOk();

        $this->actingAs($this->waka)
            ->get(route('letters.file.download', $letter))
            ->assertOk();

        // Pembina OSIS tidak berhak melihat surat ekskul ini.
        $this->actingAs($this->pembinaOsis)
            ->get(route('letters.file.download', $letter))
            ->assertForbidden();

        auth()->logout();
        $this->get(route('letters.file.download', $letter))->assertRedirect('/login');
    }

    public function test_upload_letter_full_workflow_and_print_downloads_original_file(): void
    {
        $this->actingAs($this->pembinaBasket)
            ->post(route('letters.store'), $this->payload())
            ->assertRedirect();

        $letter = Letter::query()->where('title', 'Izin Lomba Basket')->firstOrFail();

        $this->actingAs($this->pembinaBasket)->post(route('letters.submit', $letter))->assertRedirect();
        $this->assertSame(LetterStatus::DiajukanKeWaka, $letter->refresh()->status);

        $this->actingAs($this->waka)->post(route('letters.approve', $letter))->assertRedirect();

        $letter->refresh();
        $this->assertSame(LetterStatus::Disetujui, $letter->status);
        $this->assertNotNull($letter->letter_number);

        // Cetak oleh Waka pada mode upload: menandai dicetak & mengunduh file asli.
        $response = $this->actingAs($this->waka)->post(route('letters.print', $letter));
        $response->assertOk();
        $this->assertStringContainsString('.pdf', $response->headers->get('content-disposition') ?? '');

        $this->assertSame(LetterStatus::Dicetak, $letter->refresh()->status);
    }

    public function test_form_letter_can_have_attachments(): void
    {
        Storage::fake('local');

        $this->actingAs($this->osisUser)
            ->post(route('letters.store'), [
                'mode' => 'form',
                'organization_id' => $this->osisOrg->id,
                'letter_type_id' => $this->type->id,
                'title' => 'Kegiatan OSIS',
                'content' => [
                    'description' => 'Deskripsi kegiatan OSIS.',
                    'person_in_charge' => 'Ketua OSIS',
                ],
                'attachments' => [$this->pdf('proposal.pdf'), $this->pdf('rincian.pdf')],
            ])
            ->assertRedirect();

        $letter = Letter::query()->where('title', 'Kegiatan OSIS')->firstOrFail();
        $this->assertSame(2, $letter->attachments()->count());

        $attachment = $letter->attachments()->first();
        Storage::disk('local')->assertExists($attachment->file_path);

        $this->actingAs($this->osisUser)
            ->get(route('letters.show', $letter))
            ->assertOk()
            ->assertSee('proposal.pdf');

        // Unduh lampiran oleh pembuat OK, oleh Waka OK, oleh pembina ekskul lain ditolak.
        $this->actingAs($this->osisUser)->get(route('letters.attachments.download', [$letter, $attachment]))->assertOk();
        $this->actingAs($this->waka)->get(route('letters.attachments.download', [$letter, $attachment]))->assertOk();
        $this->actingAs($this->pembinaBasket)->get(route('letters.attachments.download', [$letter, $attachment]))->assertForbidden();
    }

    public function test_creator_can_delete_own_attachment_but_waka_cannot(): void
    {
        Storage::disk('local')->put('letters/1/lampiran-x.pdf', 'isi');

        $letter = Letter::factory()->create([
            'organization_id' => $this->osisOrg->id,
            'created_by' => $this->osisUser->id,
            'mode' => LetterMode::Form,
            'status' => LetterStatus::Draft,
        ]);

        $attachment = $letter->attachments()->create([
            'file_path' => 'letters/1/lampiran-x.pdf',
            'original_name' => 'lampiran-x.pdf',
            'mime' => 'application/pdf',
            'size' => 3,
        ]);

        $this->actingAs($this->waka)
            ->delete(route('letters.attachments.destroy', [$letter, $attachment]))
            ->assertForbidden();

        $this->actingAs($this->osisUser)
            ->delete(route('letters.attachments.destroy', [$letter, $attachment]))
            ->assertRedirect(route('letters.show', $letter));

        $this->assertDatabaseMissing('letter_attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing('letters/1/lampiran-x.pdf');
    }

    public function test_attachment_from_another_letter_returns_404(): void
    {
        $letterA = Letter::factory()->create([
            'organization_id' => $this->osisOrg->id,
            'created_by' => $this->osisUser->id,
            'mode' => LetterMode::Form,
        ]);

        $letterB = Letter::factory()->create([
            'organization_id' => $this->osisOrg->id,
            'created_by' => $this->osisUser->id,
            'mode' => LetterMode::Form,
        ]);

        $attachment = $letterA->attachments()->create([
            'file_path' => 'letters/x.pdf',
            'original_name' => 'x.pdf',
            'mime' => 'application/pdf',
            'size' => 1,
        ]);

        $this->actingAs($this->osisUser)
            ->get(route('letters.attachments.download', [$letterB, $attachment]))
            ->assertNotFound();

        $this->assertInstanceOf(LetterAttachment::class, $attachment->refresh());
    }

    public function test_updating_upload_letter_replaces_file_and_deletes_old(): void
    {
        $this->actingAs($this->pembinaBasket)
            ->post(route('letters.store'), $this->payload())
            ->assertRedirect();

        $letter = Letter::query()->where('title', 'Izin Lomba Basket')->firstOrFail();
        $oldPath = $letter->file_path;
        Storage::disk('local')->assertExists($oldPath);

        $payload = $this->payload(['title' => 'Izin Lomba Basket Revisi', 'file' => $this->pdf('pengganti.pdf')]);

        $this->actingAs($this->pembinaBasket)
            ->put(route('letters.update', $letter), $payload)
            ->assertRedirect(route('letters.show', $letter));

        $letter->refresh();
        $this->assertNotSame($oldPath, $letter->file_path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($letter->file_path);
    }
}
