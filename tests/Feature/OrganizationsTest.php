<?php

namespace Tests\Feature;

use App\Enums\OrganizationPosition;
use App\Models\LetterType;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationsTest extends TestCase
{
    use RefreshDatabase;

    private User $waka;

    private User $admin;

    private User $pembinaEkskul;

    private User $osisUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->waka = User::factory()->wakaKesiswaan()->create();
        $this->admin = User::factory()->admin()->create();
        $this->pembinaEkskul = User::factory()->pembinaEkskul()->create();
        $this->osisUser = User::factory()->osis()->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ekskul Futsal',
            'type' => 'ekskul',
            'code' => 'fts',
            'description' => 'Ekstrakurikuler futsal',
            'is_active' => '1',
            'pembina_user_ids' => [$this->pembinaEkskul->id],
        ], $overrides);
    }

    public function test_waka_can_create_ekskul_and_assign_existing_pembina(): void
    {
        $this->actingAs($this->waka)
            ->post(route('organizations.store'), $this->payload())
            ->assertRedirect(route('organizations.index'));

        // Kode dinormalisasi menjadi huruf besar.
        $this->assertDatabaseHas('organizations', [
            'name' => 'Ekskul Futsal',
            'type' => 'ekskul',
            'code' => 'FTS',
        ]);

        $organization = Organization::query()->where('code', 'FTS')->firstOrFail();

        $this->assertTrue($this->pembinaEkskul->isPembinaOfOrganization($organization->id));
        $this->assertDatabaseHas('organization_user', [
            'organization_id' => $organization->id,
            'user_id' => $this->pembinaEkskul->id,
            'position' => OrganizationPosition::Pembina->value,
        ]);
    }

    public function test_assigned_pembina_can_immediately_create_letter_for_new_ekskul(): void
    {
        $this->actingAs($this->waka)
            ->post(route('organizations.store'), $this->payload())
            ->assertRedirect(route('organizations.index'));

        $organization = Organization::query()->where('code', 'FTS')->firstOrFail();
        $letterType = LetterType::factory()->create();

        $this->actingAs($this->pembinaEkskul)
            ->post(route('letters.store'), [
                'mode' => 'form',
                'organization_id' => $organization->id,
                'letter_type_id' => $letterType->id,
                'title' => 'Latihan Gabungan Futsal',
                'content' => [
                    'description' => 'Latihan gabungan antar ekskul.',
                    'person_in_charge' => 'Kapten Tim',
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('letters', [
            'organization_id' => $organization->id,
            'created_by' => $this->pembinaEkskul->id,
            'title' => 'Latihan Gabungan Futsal',
        ]);
    }

    public function test_waka_cannot_create_osis_organization(): void
    {
        $this->actingAs($this->waka)
            ->post(route('organizations.store'), $this->payload([
                'name' => 'OSIS Baru',
                'type' => 'osis',
                'code' => 'OSB',
            ]))
            ->assertSessionHasErrors('type');

        $this->assertDatabaseMissing('organizations', ['code' => 'OSB']);
    }

    public function test_waka_cannot_update_osis_organization(): void
    {
        $osisOrg = Organization::factory()->osis(['code' => 'OSIS'])->create();

        $this->actingAs($this->waka)
            ->get(route('organizations.edit', $osisOrg))
            ->assertForbidden();

        $this->actingAs($this->waka)
            ->put(route('organizations.update', $osisOrg), $this->payload([
                'name' => 'OSIS Diubah',
                'type' => 'ekskul',
                'code' => 'OSIS',
            ]))
            ->assertForbidden();

        $this->assertDatabaseHas('organizations', ['id' => $osisOrg->id, 'name' => 'OSIS']);
    }

    public function test_waka_can_update_ekskul_and_replace_pembina_assignment(): void
    {
        $organization = Organization::factory()->ekskul(['name' => 'Ekskul Basket', 'code' => 'BSK'])->create();
        $organization->users()->attach($this->pembinaEkskul, ['position' => OrganizationPosition::Pembina->value]);

        $newPembina = User::factory()->pembinaEkskul()->create();

        $this->actingAs($this->waka)
            ->put(route('organizations.update', $organization), $this->payload([
                'name' => 'Ekskul Basket Putra',
                'code' => 'BSK',
                'pembina_user_ids' => [$newPembina->id],
            ]))
            ->assertRedirect(route('organizations.index'));

        $this->assertDatabaseHas('organizations', ['id' => $organization->id, 'name' => 'Ekskul Basket Putra']);
        $this->assertFalse($this->pembinaEkskul->isPembinaOfOrganization($organization->id));
        $this->assertTrue($newPembina->isPembinaOfOrganization($organization->id));
    }

    public function test_admin_can_create_osis_organization(): void
    {
        $pembinaOsis = User::factory()->pembinaOsis()->create();

        $this->actingAs($this->admin)
            ->post(route('organizations.store'), $this->payload([
                'name' => 'OSIS',
                'type' => 'osis',
                'code' => 'OSIS',
                'pembina_user_ids' => [$pembinaOsis->id],
            ]))
            ->assertRedirect(route('organizations.index'));

        $organization = Organization::query()->where('code', 'OSIS')->firstOrFail();
        $this->assertTrue($pembinaOsis->isPembinaOfOrganization($organization->id));
    }

    public function test_osis_and_pembina_cannot_manage_organizations(): void
    {
        $organization = Organization::factory()->ekskul()->create();

        foreach ([$this->osisUser, $this->pembinaEkskul] as $user) {
            $this->actingAs($user)->get(route('organizations.index'))->assertForbidden();
            $this->actingAs($user)->get(route('organizations.create'))->assertForbidden();
            $this->actingAs($user)->post(route('organizations.store'), $this->payload())->assertForbidden();
            $this->actingAs($user)->get(route('organizations.edit', $organization))->assertForbidden();
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('organizations.index'))->assertRedirect('/login');
    }

    public function test_organization_code_must_be_unique(): void
    {
        Organization::factory()->ekskul(['code' => 'FTS'])->create();

        $this->actingAs($this->waka)
            ->post(route('organizations.store'), $this->payload())
            ->assertSessionHasErrors('code');
    }

    public function test_pembina_assignment_must_be_existing_pembina_ekskul_user(): void
    {
        // User role OSIS tidak boleh ditugaskan sebagai pembina ekskul.
        $this->actingAs($this->waka)
            ->post(route('organizations.store'), $this->payload([
                'pembina_user_ids' => [$this->osisUser->id],
            ]))
            ->assertSessionHasErrors('pembina_user_ids.0');

        $this->assertDatabaseMissing('organizations', ['code' => 'FTS']);
    }
}
