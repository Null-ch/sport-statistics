<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SportSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sports = [
            [
                'name' => 'Футбол',
                'slug' => 'football',
                'description' => 'Командный вид спорта с мячом',
                'icon' => 'football-icon',
                'is_active' => true,
            ],
            [
                'name' => 'Волейбол',
                'slug' => 'volleyball',
                'description' => 'Командный вид спорта с мячом через сетку',
                'icon' => 'volleyball-icon',
                'is_active' => true,
            ],
            [
                'name' => 'Баскетбол',
                'slug' => 'basketball',
                'description' => 'Командный вид спорта с мячом и кольцами',
                'icon' => 'basketball-icon',
                'is_active' => true,
            ],
            [
                'name' => 'Теннис',
                'slug' => 'tennis',
                'description' => 'Индивидуальный или парный вид спорта с ракетками',
                'icon' => 'tennis-icon',
                'is_active' => true,
            ],
            [
                'name' => 'Хоккей',
                'slug' => 'hockey',
                'description' => 'Командный вид спорта на льду',
                'icon' => 'hockey-icon',
                'is_active' => true,
            ],
        ];

        foreach ($sports as $sport) {
            DB::table('sports')->insert(array_merge($sport, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }
} 