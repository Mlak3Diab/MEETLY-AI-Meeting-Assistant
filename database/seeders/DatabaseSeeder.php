<?php

namespace Database\Seeders;

use App\Models\User;
use Faker\Factory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Factory::create('en_US');

        $users = [
            'mlakdiab283@gmail.com',
            'KhalidSinan01@gmail.com',
            'masaalayobi@gmail.com',
            'rdwa516@gmail.com',
            'ayat.hlw123@gmail.com'
        ];

        foreach ($users as $email) {
            User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => explode('@', $email)[0],
                    'password' => Hash::make('password'),
                ]
            );
        }

        $this->call([
            UserSeeder::class,
            MeetingSeeder::class,
            SpeakerSeeder::class,
            SummarySeeder::class,
            TranscriptSeeder::class,
        ]);
    }
}
