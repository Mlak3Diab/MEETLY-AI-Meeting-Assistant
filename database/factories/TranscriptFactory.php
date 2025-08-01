<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class TranscriptFactory extends Factory
{
    public function definition(): array
    {
        return [
            // We will assign these in the Seeder
            'content' => fake()->realText(2000),
        ];
    }
}
