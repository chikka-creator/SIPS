<?php

namespace Tests\Feature;

use App\Models\LetterType;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLetterTypesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $waka;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->waka = User::factory()->wakaKesiswaan()->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Surat Keterangan',
            'code' => 'ket',
            'template_view' => 'letters.templates.generic',
            'form_schema_json' => json_encode([
                ['name' => 'description', 'label' => 'Keterangan', 'type' => 'textarea'],
            ]),
            'requires_principal' => '1',
            'is_active' => '1',
        ], $overrides);
    }

    public function test_admin_can_create_letter_type_with_principal_flag_and_schema(): void
    {
        $this->actingAs($this->admin)
            ->post(route('letter-types.store'), $this->payload())
            ->assertRedirect(route('letter-types.index'));

        $type = LetterType::query()->where('code', 'KET')->firstOrFail();

        $this->assertTrue($type->requires_principal);
        $this->assertTrue($type->is_active);
        $this->assertSame('Keterangan', $type->form_schema[0]['label']);
    }

    public function test_admin_can_toggle_requires_principal_on_update(): void
    {
        $type = LetterType::factory()->create(['code' => 'IZN', 'requires_principal' => false]);

        $this->actingAs($this->admin)
            ->put(route('letter-types.update', $type), $this->payload([
                'name' => $type->name,
                'code' => 'IZN',
                'requires_principal' => '1',
            ]))
            ->assertRedirect(route('letter-types.index'));

        $this->assertTrue($type->refresh()->requires_principal);
    }

    public function test_only_admin_can_manage_letter_types(): void
    {
        $type = LetterType::factory()->create();

        $this->actingAs($this->waka)->get(route('letter-types.index'))->assertForbidden();
        $this->actingAs($this->waka)->get(route('letter-types.create'))->assertForbidden();
        $this->actingAs($this->waka)->post(route('letter-types.store'), $this->payload())->assertForbidden();
        $this->actingAs($this->waka)->get(route('letter-types.edit', $type))->assertForbidden();
        $this->actingAs($this->waka)->put(route('letter-types.update', $type), $this->payload())->assertForbidden();
    }

    public function test_letter_type_code_must_be_unique_and_uppercase(): void
    {
        LetterType::factory()->create(['code' => 'IZN']);

        $this->actingAs($this->admin)
            ->post(route('letter-types.store'), $this->payload(['code' => 'izn']))
            ->assertSessionHasErrors('code');
    }

    public function test_form_schema_must_be_valid_json_array(): void
    {
        $this->actingAs($this->admin)
            ->post(route('letter-types.store'), $this->payload(['form_schema_json' => '{bukan json']))
            ->assertSessionHasErrors('form_schema_json');

        $this->actingAs($this->admin)
            ->post(route('letter-types.store'), $this->payload(['form_schema_json' => '"hanya string"']))
            ->assertSessionHasErrors('form_schema_json');
    }

    public function test_inactive_letter_type_is_not_offered_in_letter_form(): void
    {
        $inactive = LetterType::factory()->create(['name' => 'Jenis Nonaktif', 'is_active' => false]);
        $pembina = User::factory()->pembinaEkskul()->create();
        $org = Organization::factory()->ekskul()->create();
        $org->users()->attach($pembina, ['position' => 'pembina']);

        $this->actingAs($pembina)
            ->get(route('letters.create'))
            ->assertOk()
            ->assertDontSee('Jenis Nonaktif');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('letter-types.index'))->assertRedirect('/login');
    }
}
