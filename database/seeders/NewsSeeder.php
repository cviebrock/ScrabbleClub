<?php

namespace Database\Seeders;

use App\Models\News;
use App\Models\User;
use Illuminate\Database\Seeder;

class NewsSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::query()->first() ?? User::factory()->create();

        News::factory()->count(8)->create(['author_id' => $author->id]);
        News::factory()->inactive()->create(['author_id' => $author->id]);
    }
}
