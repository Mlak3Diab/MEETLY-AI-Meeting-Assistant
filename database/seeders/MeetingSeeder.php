<?php

namespace Database\Seeders;

use App\Models\Meeting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class MeetingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // إنشاء 50 اجتماع وهمي
        Meeting::factory()->count(50)->create();

        // ربط المستخدمين بالاجتماعات في جدول user_meeting
        $users = User::all();
        $meetings = Meeting::all();

        foreach ($users as $user) {
            // لكل مستخدم، نربطه بشكل عشوائي بـ 1 إلى 5 اجتماعات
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
    }
}
