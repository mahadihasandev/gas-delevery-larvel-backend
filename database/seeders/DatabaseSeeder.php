<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CatalogSeeder::class);

        // Demo accounts use known passwords: never seed them outside local development
        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
