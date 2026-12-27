<?php

namespace Database\Seeders;

use App\Models\BlogReview;
use Illuminate\Database\Seeder;

class BlogReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        BlogReview::factory()->count(100)->create();
    }
}
