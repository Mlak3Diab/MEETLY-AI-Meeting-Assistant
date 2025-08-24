<?php

namespace App\Jobs;

use App\Models\Meeting;
use App\Models\Transcript;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SummarizeMeetingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public Meeting $meeting;

    public function __construct(Meeting $meeting)
    {
        $this->meeting = $meeting;
    }

    public function handle(): void
    {
        $transcriptRecord = Transcript::where('meeting_id', $this->meeting->id)->first();

        if (!$transcriptRecord || empty($transcriptRecord->content)) {
            Log::warning("Final transcript not found for meeting {$this->meeting->id}. Aborting summarization.");
            return;
        }

        $fullTranscript = $transcriptRecord->content;

        $summarizerUrl = env('SUMMARIZER_API_URL');
        Log::info("Attempting to connect to: " . $summarizerUrl);
        $response = Http::timeout(120)->post($summarizerUrl, [
            'transcript' => $fullTranscript,
        ]);

        if ($response->successful()) {
            $summaryText = $response->json('summary');

            $this->meeting->summaries()->updateOrCreate(
                ['meeting_id' => $this->meeting->id],
                ['summary_text' => $summaryText]
            );}
        else {
            Log::error("Failed to summarize meeting {$this->meeting->id}. Status: {$response->status()}. Body: {$response->body()}");
            $this->release(60);
        }
    }
}
