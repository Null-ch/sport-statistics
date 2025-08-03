<?php

namespace Database\Factories;

use App\Models\Player;
use Illuminate\Database\Eloquent\Factories\Factory;

class PlayerFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Player::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'nickname' => $this->faker->optional(0.3)->userName(),
            'birth_date' => $this->faker->optional(0.8)->dateTimeBetween('-50 years', '-18 years')->format('Y-m-d'),
            'gender' => $this->faker->randomElement(['male', 'female', 'other']),
            'telegram_id' => $this->faker->unique()->numberBetween(100000000, 999999999),
            'phone' => '+7' . $this->faker->numberBetween(9000000000, 9999999999),
            'email' => $this->faker->optional(0.7)->safeEmail(),
            'avatar' => null,
            'bio' => $this->faker->optional(0.5)->paragraph(),
            'preferences' => [],
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the player is inactive.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function inactive()
    {
        return $this->state(function (array $attributes) {
            return [
                'is_active' => false,
            ];
        });
    }

    /**
     * Indicate that the player is male.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function male()
    {
        return $this->state(function (array $attributes) {
            return [
                'gender' => 'male',
            ];
        });
    }

    /**
     * Indicate that the player is female.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function female()
    {
        return $this->state(function (array $attributes) {
            return [
                'gender' => 'female',
            ];
        });
    }
} 