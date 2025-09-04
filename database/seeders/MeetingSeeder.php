<?php

namespace Database\Seeders;

use App\Models\Meeting;
use App\Models\Speaker;
use App\Models\Transcript;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class MeetingSeeder extends Seeder
{
    public function run(): void
    {
        $activeMeetings = Meeting::factory()->count(25)->state(['status' => 'active'])->create();
        $completeMeetings = Meeting::factory()->count(85)->state(['status' => 'complete'])->create();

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

        // إنشاء Transcripts لكل اجتماع Complete
        foreach ($completeMeetings as $meeting) {
            Transcript::factory()->create([
                'meeting_id' => $meeting->id
            ]);

            // إنشاء Speakers عشوائيين لكل اجتماع Complete
            $speakersCount = rand(1, 5); // عدد عشوائي من 1 إلى 5
            Speaker::factory()->count($speakersCount)->create([
                'meeting_id' => $meeting->id
            ]);

            // تحديث حقل number_of_speakers في الاجتماع
            $meeting->update(['number_of_speakers' => $speakersCount]);
        }
    }
}
