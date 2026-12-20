<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database for KLG Autos.
     * Note: SampleInventorySeeder is intentionally NOT called here;
     * run it manually in local/dev environments only.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            SettingsSeeder::class,
            CatalogSeeder::class,
            MakeModelSeeder::class,
        ]);
    }
}
