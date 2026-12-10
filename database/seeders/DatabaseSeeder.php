<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(FoundationSeeder::class);

        // demo users/suppliers/products only outside production
        if (! app()->environment('production')) {
            $this->call(DemoSeeder::class);
        }
    }
}
