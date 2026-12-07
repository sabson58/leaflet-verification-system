<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            SettingsSeeder::class,
            CategorySeeder::class,
            DemoUserSeeder::class,
        ]);

        // Sample leaflets and verification history so the dashboard has data
        // to show. Skip with: SEED_DEMO_DATA=false php artisan db:seed
        if (filter_var(env('SEED_DEMO_DATA', true), FILTER_VALIDATE_BOOLEAN)) {
            $this->call(DemoLeafletSeeder::class);
        }
    }
}
