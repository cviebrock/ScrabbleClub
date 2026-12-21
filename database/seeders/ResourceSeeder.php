<?php

namespace Database\Seeders;

use App\Models\Resource;
use App\Models\ResourceGroup;
use Illuminate\Database\Seeder;

class ResourceSeeder extends Seeder
{
    public function run(): void
    {
        ResourceGroup::factory()
            ->count(2)
            ->has(Resource::factory()->count(3), 'resources')
            ->create();

        ResourceGroup::factory()
            ->private()
            ->has(Resource::factory()->file(), 'resources')
            ->create();
    }
}
