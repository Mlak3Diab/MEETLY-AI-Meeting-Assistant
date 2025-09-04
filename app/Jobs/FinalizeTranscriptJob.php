<?php

namespace App\Jobs;

use App\Http\Controllers\CaptionController;
use App\Models\Meeting;
use Carbon\Carbon;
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

        Log::info("Starting finalization process for meeting {$this->meeting->id}...");

        // We get the fresh ID and find a new, clean object from the database.
        $meetingId = $this->meeting->id;
        $freshMeeting = Meeting::find($meetingId);

        // This is a safety check in case the meeting doesn't exist.
        if (!$freshMeeting) {
            Log::error("Meeting with ID {$meetingId} not found.");
            return;
        }
        if ($freshMeeting->last_heartbeat_at && $freshMeeting->created_at) {
            $duration = $freshMeeting->created_at->diffInMinutes($freshMeeting->last_heartbeat_at);
        } else {
            Log::error("Missing timestamps for meeting {$meetingId}");
            return;
        }

        $duration = abs($freshMeeting->last_heartbeat_at->diffInMinutes($freshMeeting->created_at));
        $freshMeeting->update([
            'duration' => $duration
        ]);


        $controller = new CaptionController();
        $response = $controller->finalizeMeetingTranscript($this->meeting->meet_id);

        if ($response->status() !== 200) {
            Log::error("Failed to finalize transcript for meeting {$this->meeting->id}. Status: {$response->status()}");
            $this->fail();
        }
        Log::info("Transcript for meeting {$this->meeting->id} finalized successfully.");
    }
}
