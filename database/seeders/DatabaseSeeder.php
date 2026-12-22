<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Demo data for local development only. No users are seeded: create your
     * account with `php artisan user:create`.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        Product::factory()->count(25)->create();
    }
}
