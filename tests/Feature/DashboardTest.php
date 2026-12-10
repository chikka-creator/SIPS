<?php

namespace Tests\Feature;

use App\Enums\OrganizationPosition;
use App\Enums\UserRole;
use App\Models\Letter;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_each_role_sees_their_role_label_on_dashboard(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = User::factory()->withRole($role)->create();

            $this->actingAs($user)
                ->get('/dashboard')
                ->assertOk()
                ->assertSee($role->label())
                ->assertSee('Ringkasan Surat');

            auth()->logout();
        }
    }

    public function test_dashboard_shows_only_visible_recent_letters(): void
    {
        $osisOrg = Organization::factory()->osis(['code' => 'OSIS'])->create();
        $basketOrg = Organization::factory()->ekskul(['code' => 'BSK'])->create();

        $osisUser = User::factory()->osis()->create();
        $osisUser->organizations()->attach($osisOrg, ['position' => OrganizationPosition::Pengurus->value]);

        $pembina = User::factory()->pembinaEkskul()->create();

        Letter::factory()->create([
            'organization_id' => $osisOrg->id,
            'created_by' => $osisUser->id,
            'title' => 'Surat Kegiatan OSIS Terlihat',
        ]);

        Letter::factory()->create([
            'organization_id' => $basketOrg->id,
            'created_by' => $pembina->id,
            'title' => 'Surat Ekskul Rahasia',
        ]);

        $this->actingAs($osisUser)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Surat Kegiatan OSIS Terlihat')
            ->assertDontSee('Surat Ekskul Rahasia');
    }
}
