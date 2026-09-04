<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ReferenceDataSeeder::class,
            AdministratorSeeder::class,
        ]);

        // Development and demonstration records only. Never run in production.
        if (app()->environment(['local', 'testing', 'development'])) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
