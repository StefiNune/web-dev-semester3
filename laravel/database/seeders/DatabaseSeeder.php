<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Comment;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RoleSeeder::class, ModeratorSeeder::class]);

        if (Article::query()->doesntExist()) {
            Article::factory()->count(10)->create();
        }

        if (Comment::query()->doesntExist()) {
            Article::query()->each(function (Article $article) {
                Comment::factory()->for($article)->count(2)->create(['is_approved' => true]);
            });
        }
    }
}
