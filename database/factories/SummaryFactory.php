<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Meeting;

class SummaryFactory extends Factory
{
    public function definition(): array
    {
        return [
//            'meeting_id' => Meeting::factory(),
            'summary_text' => fake()->realText(800),
        ];
    }
}
