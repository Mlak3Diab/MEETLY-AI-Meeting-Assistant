<?php

namespace App\Console\Commands;

use App\Jobs\FinalizeTranscriptJob;
use App\Jobs\SummarizeMeetingJob;
use App\Models\Meeting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;

class CheckInactiveMeetings extends Command
{


    protected $signature = 'meetings:check-inactive';

    protected $description = 'Checks for active meetings with no recent heartbeat and marks them as complete.';

    public function handle(): void
    {
        $this->info('Starting check for inactive meetings...');

        $inactiveThreshold = now()->subSeconds(5);

        $inactiveMeetings = Meeting::where('status', '!=', 'complete')
            ->whereNotNull('last_heartbeat_at')
            ->where('last_heartbeat_at', '<', $inactiveThreshold)
            ->get();

        if ($inactiveMeetings->isEmpty()) {
            $this->info('No inactive meetings found.');
            return;
        }

        $this->info("Found {$inactiveMeetings->count()} inactive meetings to mark as complete.");

        foreach ($inactiveMeetings as $meeting) {
            $meeting->status = 'complete';
            $meeting->save();

            Bus::chain([
                new FinalizeTranscriptJob($meeting),
                new SummarizeMeetingJob($meeting),
            ])->dispatch();

            $logMessage = "Meeting {$meeting->meet_id} was automatically marked as complete and dispatched for summarization.";
            Log::info($logMessage);
            $this->info($logMessage);
        }

        $this->info('Finished processing inactive meetings.');
    }
}
