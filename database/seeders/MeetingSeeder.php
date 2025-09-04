<?php

namespace Database\Seeders;

use App\Models\Meeting;
use App\Models\Speaker;
use App\Models\Summary;
use App\Models\Transcript;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Faker\Factory as Faker;

class MeetingSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create();
        $generateMeetId = function () {
            $prefix = bin2hex(random_bytes(3));
            $characters = 'abcdefghijklmnopqrstuvwxyz';
            $suffix = substr(str_shuffle($characters), 0, 4);
            return "{$prefix}-{$suffix}";
        };

        $activeMeetings = collect();
        for ($i = 0; $i < 15; $i++) {
            $activeMeetings->push(Meeting::factory()->create([
                'meet_id' => $generateMeetId(),
                'status' => 'active',
                'meeting_date' => now()
            ]));
        }

        $completeMeetings = collect();
        for ($i = 0; $i < 65; $i++) {
            $completeMeetings->push(Meeting::factory()->create([
                'meet_id' => $generateMeetId(),
                'status' => 'complete',
                'meeting_date' => now()
            ]));
        }

        $users = User::all();
        $meetings = Meeting::all();

        foreach ($users as $user) {
            $randomMeetings = $meetings->random(rand(1, 5));
            foreach ($randomMeetings as $meeting) {
                DB::table('user_meeting')->insert([
                    'user_id' => $user->id,
                    'meeting_id' => $meeting->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        foreach ($completeMeetings as $meeting) {
            Transcript::factory()->create([
                'meeting_id' => $meeting->id
            ]);

            $speakersCount = rand(1, 5);
            Speaker::factory()->count($speakersCount)->create([
                'meeting_id' => $meeting->id
            ]);

            $meeting->update(['number_of_speakers' => $speakersCount]);

            Summary::factory()->create([
                'meeting_id' => $meeting->id
            ]);
        }
    }
}
