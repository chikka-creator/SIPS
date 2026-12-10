<?php

namespace Tests\Feature;

use App\Enums\OrganizationPosition;
use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUsersTest extends TestCase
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
            'name' => 'Pembina Futsal Baru',
            'email' => 'pembina.futsal@sips.test',
            'username' => 'pembina.futsal',
            'password' => 'password-rahasia',
            'password_confirmation' => 'password-rahasia',
            'role' => 'pembina_ekskul',
            'nip' => '198001012005011001',
            'phone' => '0812000000',
            'is_active' => '1',
        ], $overrides);
    }

    public function test_admin_can_create_user_with_organization_assignment_and_login(): void
    {
        $ekskul = Organization::factory()->ekskul(['code' => 'FTS'])->create();

        $this->actingAs($this->admin)
            ->post(route('users.store'), $this->payload([
                'organization_ids' => [$ekskul->id],
                'organization_position' => 'pembina',
            ]))
            ->assertRedirect(route('users.index'));

        $user = User::query()->where('email', 'pembina.futsal@sips.test')->firstOrFail();
        $this->assertSame(UserRole::PembinaEkskul, $user->role);
        $this->assertTrue($user->isPembinaOfOrganization($ekskul->id));

        // Bisa login dengan username baru.
        auth()->logout();
        $this->post('/login', ['email' => 'pembina.futsal', 'password' => 'password-rahasia'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_default_position_is_pembina_for_pembina_roles(): void
    {
        $ekskul = Organization::factory()->ekskul()->create();

        $this->actingAs($this->admin)
            ->post(route('users.store'), $this->payload([
                'organization_ids' => [$ekskul->id],
                // organization_position dikosongkan -> otomatis Pembina untuk pembina_ekskul
            ]))
            ->assertRedirect(route('users.index'));

        $user = User::query()->where('username', 'pembina.futsal')->firstOrFail();
        $this->assertDatabaseHas('organization_user', [
            'user_id' => $user->id,
            'organization_id' => $ekskul->id,
            'position' => OrganizationPosition::Pembina->value,
        ]);
    }

    public function test_non_admin_cannot_manage_users(): void
    {
        $target = User::factory()->osis()->create();

        foreach ([$this->waka, $target] as $user) {
            $this->actingAs($user)->get(route('users.index'))->assertForbidden();
            $this->actingAs($user)->get(route('users.create'))->assertForbidden();
            $this->actingAs($user)->post(route('users.store'), $this->payload())->assertForbidden();
            $this->actingAs($user)->get(route('users.edit', $target))->assertForbidden();
        }
    }

    public function test_admin_can_update_role_organizations_and_password(): void
    {
        $orgA = Organization::factory()->ekskul(['code' => 'AAA'])->create();
        $orgB = Organization::factory()->ekskul(['code' => 'BBB'])->create();

        $user = User::factory()->pembinaEkskul()->create();
        $user->organizations()->attach($orgA, ['position' => 'pembina']);

        $this->actingAs($this->admin)
            ->put(route('users.update', $user), $this->payload([
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                'password' => '',
                'password_confirmation' => '',
                'role' => 'admin',
                'organization_ids' => [$orgB->id],
                'organization_position' => 'pengurus',
            ]))
            ->assertRedirect(route('users.index'));

        $user->refresh();
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertFalse($user->isMemberOfOrganization($orgA->id));
        $this->assertTrue($user->isMemberOfOrganization($orgB->id));

        // Password lama (factory: "password") tetap berlaku karena form kosong.
        auth()->logout();
        $this->post('/login', ['email' => $user->username, 'password' => 'password'])
            ->assertRedirect('/dashboard');
    }

    public function test_admin_cannot_deactivate_or_demote_self(): void
    {
        $this->actingAs($this->admin)
            ->put(route('users.update', $this->admin), $this->payload([
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'username' => $this->admin->username,
                'password' => '',
                'password_confirmation' => '',
                'role' => 'osis',
                'is_active' => '0',
            ]))
            ->assertSessionHasErrors('role');

        $this->admin->refresh();
        $this->assertSame(UserRole::Admin, $this->admin->role);
        $this->assertTrue($this->admin->is_active);
    }

    public function test_email_and_username_must_be_unique(): void
    {
        User::factory()->create([
            'email' => 'sudah.ada@sips.test',
            'username' => 'sudah.ada',
        ]);

        $this->actingAs($this->admin)
            ->post(route('users.store'), $this->payload([
                'email' => 'sudah.ada@sips.test',
                'username' => 'baru.unik',
            ]))
            ->assertSessionHasErrors('email');

        $this->actingAs($this->admin)
            ->post(route('users.store'), $this->payload([
                'email' => 'baru@sips.test',
                'username' => 'sudah.ada',
            ]))
            ->assertSessionHasErrors('username');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('users.index'))->assertRedirect('/login');
    }
}
