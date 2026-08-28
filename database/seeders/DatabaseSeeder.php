<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Only system roles/permissions — no demo/test data in production.
        $this->call([
            RolesAndPermissionsSeeder::class,
        ]);
    }
}