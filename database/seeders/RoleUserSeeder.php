<?php

namespace Database\Seeders;

use App\Enums\OrganizationPosition;
use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RoleUserSeeder extends Seeder
{
    /**
     * Satu akun demo per role.
     *
     * Password diambil dari env SEED_DEMO_PASSWORD; bila tidak diisi,
     * fallback ke "password" dan dicetak ke console saat seeding
     * (brief §10.7 — jangan hardcode kredensial produksi di kode).
     */
    public function run(): void
    {
        $passwordFromEnv = env('SEED_DEMO_PASSWORD');
        $password = $passwordFromEnv ?: 'password';

        $users = [
            [
                'name' => 'Pengurus OSIS (Demo)',
                'email' => 'osis@sips.test',
                'username' => 'osis',
                'role' => UserRole::Osis,
                'nip' => null,
                'phone' => null,
            ],
            [
                'name' => 'Pembina OSIS (Demo)',
                'email' => 'pembina.osis@sips.test',
                'username' => 'pembina.osis',
                'role' => UserRole::PembinaOsis,
                'nip' => '197001011990011001',
                'phone' => null,
            ],
            [
                'name' => 'Pembina Ekskul (Demo)',
                'email' => 'pembina.ekskul@sips.test',
                'username' => 'pembina.ekskul',
                'role' => UserRole::PembinaEkskul,
                'nip' => '197502022000122002',
                'phone' => null,
            ],
            [
                'name' => 'Waka Kesiswaan (Demo)',
                'email' => 'waka@sips.test',
                'username' => 'waka',
                'role' => UserRole::WakaKesiswaan,
                'nip' => '196803031995032003',
                'phone' => null,
            ],
            [
                'name' => 'Kepala Sekolah (Demo)',
                'email' => 'kepsek@sips.test',
                'username' => 'kepsek',
                'role' => UserRole::KepalaSekolah,
                'nip' => '196501011990031001',
                'phone' => null,
            ],
            [
                'name' => 'Admin (Demo)',
                'email' => 'admin@sips.test',
                'username' => 'admin',
                'role' => UserRole::Admin,
                'nip' => null,
                'phone' => null,
            ],
        ];

        $created = [];

        foreach ($users as $data) {
            $user = User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'username' => $data['username'] ?? null,
                    'role' => $data['role'],
                    'nip' => $data['nip'],
                    'phone' => $data['phone'],
                    'password' => Hash::make($password),
                    'email_verified_at' => now(),
                    'is_active' => true,
                ]
            );

            $created[$data['role']->value] = $user;
        }

        $this->attach($created[UserRole::Osis->value], 'OSIS', OrganizationPosition::Pengurus);
        $this->attach($created[UserRole::PembinaOsis->value], 'OSIS', OrganizationPosition::Pembina);
        $this->attach($created[UserRole::PembinaEkskul->value], 'BSK', OrganizationPosition::Pembina);
        $this->attach($created[UserRole::PembinaEkskul->value], 'ITC', OrganizationPosition::Pembina);

        if ($this->command) {
            $this->command->info('Akun demo SIPS dibuat (password: '.($passwordFromEnv ? 'dari SEED_DEMO_PASSWORD' : '"password"').'):');
            foreach ($users as $data) {
                $this->command->info('  - '.$data['email'].' ('.$data['role']->label().')');
            }
            if (! $passwordFromEnv) {
                $this->command->warn('PERINGATAN: password demo default dipakai. Set SEED_DEMO_PASSWORD di .env sebelum seeding di lingkungan non-lokal.');
            }
        }
    }

    private function attach(User $user, string $organizationCode, OrganizationPosition $position): void
    {
        $organization = Organization::query()->where('code', $organizationCode)->first();

        if (! $organization) {
            return;
        }

        $user->organizations()->syncWithoutDetaching([
            $organization->id => ['position' => $position->value],
        ]);
    }
}
