<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isLocal()) {
            User::factory()->create([
                'name'  => 'Test Admin',
                'email' => 'admin@example.com',
            ]);
        }

        $this->call([
            PageSeeder::class,
            WordListSeeder::class,
            PlayerSeeder::class,
            NewsSeeder::class,
            ResourceSeeder::class,
        ]);
    }
}
