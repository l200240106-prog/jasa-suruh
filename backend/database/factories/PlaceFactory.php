<?php

namespace Database\Factories;

use App\Models\Place;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Place>
 */
class PlaceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->streetName(),
            'address' => fake()->address(),
            'lat' => fake()->latitude(-7.57, -7.54),
            'lng' => fake()->longitude(110.76, 110.78),
        ];
    }

    /**
     * Tempat umum tanpa pemilik.
     */
    public function public(): static
    {
        return $this->state(fn (array $attributes) => ['user_id' => null]);
    }
}
