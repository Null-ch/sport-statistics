<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TestPlayerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $players = [
            [
                'first_name' => 'Иван',
                'last_name' => 'Иванов',
                'nickname' => 'ivan_sport',
                'birth_date' => '1990-05-15',
                'gender' => 'male',
                'telegram_id' => '123456789',
                'phone' => '+79001234567',
                'email' => 'ivan@example.com',
                'is_active' => true,
            ],
            [
                'first_name' => 'Петр',
                'last_name' => 'Петров',
                'nickname' => 'peter_tennis',
                'birth_date' => '1988-03-20',
                'gender' => 'male',
                'telegram_id' => '987654321',
                'phone' => '+79007654321',
                'email' => 'peter@example.com',
                'is_active' => true,
            ],
            [
                'first_name' => 'Анна',
                'last_name' => 'Сидорова',
                'nickname' => 'anna_volleyball',
                'birth_date' => '1992-07-10',
                'gender' => 'female',
                'telegram_id' => '555666777',
                'phone' => '+79005556667',
                'email' => 'anna@example.com',
                'is_active' => true,
            ],
            [
                'first_name' => 'Михаил',
                'last_name' => 'Козлов',
                'nickname' => 'mike_basketball',
                'birth_date' => '1985-11-25',
                'gender' => 'male',
                'telegram_id' => '111222333',
                'phone' => '+79001112223',
                'email' => 'mike@example.com',
                'is_active' => true,
            ],
        ];

        foreach ($players as $player) {
            DB::table('players')->insert(array_merge($player, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }
} 