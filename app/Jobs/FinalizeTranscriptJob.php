<?php

namespace App\Jobs;

use App\Http\Controllers\CaptionController;
use App\Models\Meeting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class FinalizeTranscriptJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public Meeting $meeting;

    public function __construct(Meeting $meeting)
    {
        $this->meeting= $meeting;
    }

    public function handle(): void
    {
        Log::info("Starting finalization process for meeting {$this->meeting->id}...");

        $controller = new CaptionController();
        $response = $controller->finalizeMeetingTranscript($this->meeting->meet_id);

        if ($response->status() !== 200) {
            Log::error("Failed to finalize transcript for meeting {$this->meeting->id}. Status: {$response->status()}");
            $this->fail();
        }
        Log::info("Transcript for meeting {$this->meeting->id} finalized successfully.");
    }
}
