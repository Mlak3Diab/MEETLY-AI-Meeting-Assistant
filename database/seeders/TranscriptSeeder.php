<?php

namespace Database\Seeders;

use App\Models\Transcript;
use Illuminate\Database\Seeder;

class TranscriptSeeder extends Seeder
{
    public function run(): void
    {
        Transcript::factory()->count(150)->create();
    }
}
