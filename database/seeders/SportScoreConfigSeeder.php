<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SportScoreConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Получаем ID видов спорта
        $footballId = DB::table('sports')->where('slug', 'football')->value('id');
        $volleyballId = DB::table('sports')->where('slug', 'volleyball')->value('id');
        $basketballId = DB::table('sports')->where('slug', 'basketball')->value('id');
        $tennisId = DB::table('sports')->where('slug', 'tennis')->value('id');
        $hockeyId = DB::table('sports')->where('slug', 'hockey')->value('id');

        $configs = [
            // Футбол
            [
                'sport_id' => $footballId,
                'name' => 'Стандартный матч',
                'sets' => 2,
                'points_per_set' => 45,
                'points_for_win' => 1,
                'is_active' => true,
            ],
            // Волейбол
            [
                'sport_id' => $volleyballId,
                'name' => 'Стандартный матч',
                'sets' => 3,
                'points_per_set' => 25,
                'points_for_win' => 2,
                'is_active' => true,
            ],
            // Баскетбол
            [
                'sport_id' => $basketballId,
                'name' => 'Стандартный матч',
                'sets' => 4,
                'points_per_set' => 12,
                'points_for_win' => 2,
                'is_active' => true,
            ],
            // Теннис
            [
                'sport_id' => $tennisId,
                'name' => 'Одиночный разряд',
                'sets' => 2,
                'points_per_set' => 6,
                'points_for_win' => 2,
                'is_active' => true,
            ],
            // Хоккей
            [
                'sport_id' => $hockeyId,
                'name' => 'Стандартный матч',
                'sets' => 3,
                'points_per_set' => 20,
                'points_for_win' => 1,
                'is_active' => true,
            ],
        ];

        foreach ($configs as $config) {
            DB::table('sport_score_configs')->insert(array_merge($config, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }
} 