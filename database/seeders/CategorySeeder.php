<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Telefoane', 'slug' => 'telefoane', 'color' => 'lavender'],
            ['name' => 'Huse', 'slug' => 'huse', 'color' => 'peach'],
            ['name' => 'Încărcătoare', 'slug' => 'incarcatoare', 'color' => 'mint'],
            ['name' => 'Căști', 'slug' => 'casti', 'color' => 'sky'],
            ['name' => 'Folii', 'slug' => 'folii', 'color' => 'rose'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
