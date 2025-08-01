<?php

namespace Database\Seeders;

use App\Models\Meeting;
use App\Models\Speaker;
use App\Models\Transcript;
use Illuminate\Database\Seeder;

class TranscriptSeeder extends Seeder
{
    public function run(): void
    {
        // Get all existing meeting and speaker IDs
        $meetingIds = Meeting::pluck('id');
        $speakerIds = Speaker::pluck('id');

        // Check if there are any meetings and speakers
        if ($meetingIds->isEmpty() || $speakerIds->isEmpty()) {
            // Log an error or handle the case where there's no data to link to
            return;
        }

        // Create 150 transcripts and assign random IDs
        Transcript::factory()->count(150)->create([
            'meeting_id' => function () use ($meetingIds) {
                return $meetingIds->random();
            },
            'speaker_id' => function () use ($speakerIds) {
                return $speakerIds->random();
            },
        ]);
    }
}
