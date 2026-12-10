<?php

namespace Tests\Feature;

use App\Enums\LetterStatus;
use App\Enums\OrganizationPosition;
use App\Models\Letter;
use App\Models\Organization;
use App\Models\User;
use App\Policies\LetterPolicy;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private LetterPolicy $policy;

    private Organization $osisOrg;

    private Organization $basketOrg;

    private Organization $itOrg;

    private User $osisUser;

    private User $pembinaOsis;

    private User $pembinaBasket;

    private User $waka;

    private User $kepsek;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = app(LetterPolicy::class);
        $this->osisOrg = Organization::factory()->osis(['code' => 'OSIS'])->create();
        $this->basketOrg = Organization::factory()->ekskul(['name' => 'Ekskul Basket', 'code' => 'BSK'])->create();
        $this->itOrg = Organization::factory()->ekskul(['name' => 'IT Club', 'code' => 'ITC'])->create();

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

    private function letterFor(Organization $organization, User $creator, LetterStatus $status = LetterStatus::Draft): Letter
    {
        return Letter::factory()->create([
            'organization_id' => $organization->id,
            'created_by' => $creator->id,
            'status' => $status,
        ]);
    }

    public function test_osis_can_view_own_organization_letter_but_not_ekskul_letter(): void
    {
        $osisLetter = $this->letterFor($this->osisOrg, $this->osisUser);
        $basketLetter = $this->letterFor($this->basketOrg, $this->pembinaBasket);

        $this->assertTrue($this->policy->view($this->osisUser, $osisLetter));
        $this->assertFalse($this->policy->view($this->osisUser, $basketLetter));
    }

    public function test_pembina_osis_can_view_osis_letter_only(): void
    {
        $osisLetter = $this->letterFor($this->osisOrg, $this->osisUser);
        $basketLetter = $this->letterFor($this->basketOrg, $this->pembinaBasket);

        $this->assertTrue($this->policy->view($this->pembinaOsis, $osisLetter));
        $this->assertFalse($this->policy->view($this->pembinaOsis, $basketLetter));
    }

    public function test_pembina_ekskul_can_view_only_organizations_they_guide(): void
    {
        $basketLetter = $this->letterFor($this->basketOrg, $this->pembinaBasket);
        $itLetter = $this->letterFor($this->itOrg, $this->pembinaBasket);
        $osisLetter = $this->letterFor($this->osisOrg, $this->osisUser);

        $this->assertTrue($this->policy->view($this->pembinaBasket, $basketLetter));
        $this->assertFalse($this->policy->view($this->pembinaBasket, $itLetter));
        $this->assertFalse($this->policy->view($this->pembinaBasket, $osisLetter));
    }

    public function test_waka_kepsek_and_admin_can_view_all_letters(): void
    {
        $osisLetter = $this->letterFor($this->osisOrg, $this->osisUser);
        $basketLetter = $this->letterFor($this->basketOrg, $this->pembinaBasket);

        foreach ([$this->waka, $this->kepsek, $this->admin] as $viewer) {
            $this->assertTrue($this->policy->view($viewer, $osisLetter));
            $this->assertTrue($this->policy->view($viewer, $basketLetter));
        }
    }

    public function test_admin_cannot_review_letters(): void
    {
        $toWaka = $this->letterFor($this->osisOrg, $this->osisUser, LetterStatus::DiajukanKeWaka);
        $toPembina = $this->letterFor($this->osisOrg, $this->osisUser, LetterStatus::DiajukanKePembina);
        $toKepsek = $this->letterFor($this->basketOrg, $this->pembinaBasket, LetterStatus::DiajukanKeKepsek);

        $this->assertFalse($this->policy->reviewWaka($this->admin, $toWaka));
        $this->assertFalse($this->policy->reviewPembina($this->admin, $toPembina));
        $this->assertFalse($this->policy->reviewKepsek($this->admin, $toKepsek));
    }

    public function test_inactive_user_cannot_view_any_letter(): void
    {
        $inactiveWaka = User::factory()->wakaKesiswaan()->inactive()->create();
        $letter = $this->letterFor($this->osisOrg, $this->osisUser);

        $this->assertFalse($this->policy->view($inactiveWaka, $letter));
        $this->assertFalse($this->policy->viewAny($inactiveWaka));
    }

    public function test_create_for_organization_rules(): void
    {
        $this->assertTrue($this->policy->createForOrganization($this->osisUser, $this->osisOrg));
        $this->assertFalse($this->policy->createForOrganization($this->osisUser, $this->basketOrg));

        $this->assertTrue($this->policy->createForOrganization($this->pembinaBasket, $this->basketOrg));
        $this->assertFalse($this->policy->createForOrganization($this->pembinaBasket, $this->itOrg));
        $this->assertFalse($this->policy->createForOrganization($this->pembinaBasket, $this->osisOrg));

        $this->assertFalse($this->policy->createForOrganization($this->waka, $this->basketOrg));
        $this->assertFalse($this->policy->create($this->pembinaOsis));
        $this->assertTrue($this->policy->create($this->osisUser));
        $this->assertTrue($this->policy->create($this->pembinaBasket));
    }

    public function test_only_creator_can_update_editable_letter(): void
    {
        $draft = $this->letterFor($this->osisOrg, $this->osisUser, LetterStatus::Draft);
        $approved = $this->letterFor($this->osisOrg, $this->osisUser, LetterStatus::Disetujui);
        $revisi = $this->letterFor($this->osisOrg, $this->osisUser, LetterStatus::Revisi);
        $otherOsiUser = User::factory()->osis()->create();
        $otherOsiUser->organizations()->attach($this->osisOrg, ['position' => OrganizationPosition::Pengurus->value]);

        $this->assertTrue($this->policy->update($this->osisUser, $draft));
        $this->assertTrue($this->policy->update($this->osisUser, $revisi));
        $this->assertFalse($this->policy->update($this->osisUser, $approved));
        $this->assertFalse($this->policy->update($otherOsiUser, $draft));
        $this->assertFalse($this->policy->update($this->waka, $draft));
    }

    public function test_review_permissions_match_status_and_role(): void
    {
        $toPembina = $this->letterFor($this->osisOrg, $this->osisUser, LetterStatus::DiajukanKePembina);
        $toWaka = $this->letterFor($this->basketOrg, $this->pembinaBasket, LetterStatus::DiajukanKeWaka);
        $toKepsek = $this->letterFor($this->basketOrg, $this->pembinaBasket, LetterStatus::DiajukanKeKepsek);

        $this->assertTrue($this->policy->reviewPembina($this->pembinaOsis, $toPembina));
        $this->assertFalse($this->policy->reviewPembina($this->waka, $toPembina));

        $this->assertTrue($this->policy->reviewWaka($this->waka, $toWaka));
        $this->assertFalse($this->policy->reviewWaka($this->kepsek, $toWaka));

        $this->assertTrue($this->policy->reviewKepsek($this->kepsek, $toKepsek));
        $this->assertFalse($this->policy->reviewKepsek($this->waka, $toKepsek));
    }

    public function test_visible_to_scope_matches_policy(): void
    {
        $this->letterFor($this->osisOrg, $this->osisUser);
        $this->letterFor($this->basketOrg, $this->pembinaBasket);
        $this->letterFor($this->itOrg, $this->pembinaBasket);

        $this->assertSame(1, Letter::query()->visibleTo($this->osisUser)->count());
        $this->assertSame(1, Letter::query()->visibleTo($this->pembinaOsis)->count());
        $this->assertSame(1, Letter::query()->visibleTo($this->pembinaBasket)->count());
        $this->assertSame(3, Letter::query()->visibleTo($this->waka)->count());
        $this->assertSame(3, Letter::query()->visibleTo($this->kepsek)->count());
        $this->assertSame(3, Letter::query()->visibleTo($this->admin)->count());
    }

    public function test_inactive_user_cannot_login(): void
    {
        $inactive = User::factory()->osis()->inactive()->create([
            'email' => 'inactive@sips.test',
        ]);

        $this->post('/login', [
            'email' => 'inactive@sips.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_can_login_with_username_instead_of_email(): void
    {
        User::factory()->osis()->create([
            'email' => 'login.username@sips.test',
            'username' => 'pengurus.osis',
        ]);

        $this->post('/login', [
            'email' => 'pengurus.osis',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }

    public function test_user_can_still_login_with_email(): void
    {
        User::factory()->osis()->create([
            'email' => 'tetap.email@sips.test',
            'username' => 'tetapemail',
        ]);

        $this->post('/login', [
            'email' => 'tetap.email@sips.test',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }

    public function test_username_must_be_unique(): void
    {
        User::factory()->create(['username' => 'sama']);

        $this->expectException(QueryException::class);

        User::factory()->create(['username' => 'sama']);
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Publik',
            'email' => 'publik@sips.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'publik@sips.test']);
    }
}
