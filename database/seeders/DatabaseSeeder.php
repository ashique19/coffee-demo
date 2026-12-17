<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            OwnerAdminSeeder::class,
            HealthyBrewMenuSeeder::class,
            DemoFancyCoffeeSeeder::class,
            DemoShowcaseDataSeeder::class,
        ]);
    }
}
