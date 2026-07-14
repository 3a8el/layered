<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/* Local dev only — seeds fake accounts alongside the real product catalog.
   Production should run ProductSeeder alone and create its admin account
   via `php artisan admin:create`, which prompts for a real password
   instead of hardcoding one here. */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::factory()->create([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test@example.com',
        ]);

        User::factory()->create([
            'first_name' => 'Layered',
            'last_name' => 'Admin',
            'email' => 'admin@layered.eg',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $this->call(ProductSeeder::class);
    }
}
