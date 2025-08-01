<?php

namespace Database\Seeders;

use App\Models\Meeting;
use App\Models\Speaker;
use Illuminate\Database\Seeder;

class SpeakerSeeder extends Seeder
{
    public function run(): void
    {
        $meetingIds = Meeting::pluck('id');

        Speaker::factory()->count(100)->create([
            'meeting_id' => function () use ($meetingIds) {
                return $meetingIds->random();
            },
        ]);
    }
}
