<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Meeting;
use App\Models\Speaker;

class TranscriptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'meeting_id' => Meeting::factory(),
            'speaker_id' => Speaker::factory(),
            'content' => fake()->realText(2000),
        ];
    }
}
