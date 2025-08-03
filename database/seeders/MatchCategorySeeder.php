<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MatchCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Новички',
                'slug' => 'novices',
                'description' => 'Категория для начинающих игроков',
                'color' => '#28a745',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'Любители',
                'slug' => 'amateurs',
                'description' => 'Категория для любительского уровня',
                'color' => '#17a2b8',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Профи',
                'slug' => 'professionals',
                'description' => 'Категория для профессиональных игроков',
                'color' => '#dc3545',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'Детские',
                'slug' => 'children',
                'description' => 'Категория для детских команд',
                'color' => '#ffc107',
                'sort_order' => 4,
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            DB::table('match_categories')->insert(array_merge($category, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }
} 