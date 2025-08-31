<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class MeetingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->realText(30),
            'duration' => fake()->numberBetween(30, 120),
            'meeting_date' => fake()->dateTimeBetween('-1 year', 'now'),
            'number_of_speakers' => fake()->numberBetween(1, 5),
            'status' => $this->faker->randomElement(['active', 'complete']),
        ];
    }
}
