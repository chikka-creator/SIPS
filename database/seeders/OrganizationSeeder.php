<?php

namespace Database\Seeders;

use App\Enums\OrganizationType;
use App\Models\Organization;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $organizations = [
            [
                'name' => 'OSIS',
                'type' => OrganizationType::Osis,
                'code' => 'OSIS',
                'description' => 'Organisasi Siswa Intra Sekolah SMKN 1 Surabaya',
            ],
            [
                'name' => 'Ekskul Basket',
                'type' => OrganizationType::Ekskul,
                'code' => 'BSK',
                'description' => 'Ekstrakurikuler Basket (contoh)',
            ],
            [
                'name' => 'IT Club',
                'type' => OrganizationType::Ekskul,
                'code' => 'ITC',
                'description' => 'Ekstrakurikuler IT Club (contoh)',
            ],
        ];

        foreach ($organizations as $organization) {
            Organization::query()->updateOrCreate(
                ['code' => $organization['code']],
                [...$organization, 'is_active' => true]
            );
        }
    }
}
