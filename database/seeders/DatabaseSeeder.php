<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            OrganizationSeeder::class,
            RoleUserSeeder::class,
            LetterTypeSeeder::class,
            SettingSeeder::class,
            // Hanya berjalan di environment local (data contoh tampilan).
            SampleLetterSeeder::class,
        ]);
    }
}
