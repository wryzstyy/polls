<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $items = json_decode(file_get_contents(base_path('media/categories.json')), true);
        $now = now();

        foreach ($items as $item) {
            DB::table('categories')->updateOrInsert(
                ['title' => trim($item['title'])],
                ['created_at' => $now, 'updated_at' => $now]
            );
        }
    }
}