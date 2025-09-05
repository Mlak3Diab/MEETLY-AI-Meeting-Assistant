<?php
namespace App\Http\Controllers;
use App\Models\Speaker;
use App\Models\Task;
use App\Services\GoogleCalendarService;
use App\Services\TaskExtractionService;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Meeting;
use App\Models\CaptionFile;
use App\Models\Transcript;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CaptionController extends Controller
{

    public function finalizeMeetingTranscript(string $meetId): \Illuminate\Http\JsonResponse
    {

        $meeting = Meeting::where('meet_id', $meetId)->first();
        if (!$meeting) {
            return response()->json(['message' => 'Meeting not found.'], 404);
        }

        $captionFileRecords = CaptionFile::where('meeting_id', $meetId)->get();

        if ($captionFileRecords->isEmpty()) {
            return response()->json(['message' => 'No raw captions found for this meeting to merge.'], 404);
        }

        $allCaptions = new Collection();
        $uniqueSpeakersNames = collect();
        foreach ($captionFileRecords as $record) {
            $uploaderUser = $record->user;
            if ($uploaderUser) {
                $uploaderName = $uploaderUser->name;
                $captionsData = $record->raw_captions;
                if (is_array($captionsData)) {
                    $modifiedCaptions = collect($captionsData)->map(function ($caption) use ($uploaderName) {
                        if (strtolower($caption['speaker']) === 'you' || str_starts_with(strtolower($caption['speaker']), 'you ')) {
                            $caption['speaker'] = $uploaderName;
                        }
                        return $caption;
                    });
                    $allCaptions = $allCaptions->merge($modifiedCaptions);
                }}

            $uniqueSpeakersNames = $allCaptions->pluck('speaker')->unique()->values();

            $meeting->speakers()->delete();

            $speakersToCreate = $uniqueSpeakersNames->map(function ($name) use ($meeting) {
                return [
                    'name' => $name,
                    'meeting_id' => $meeting->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->all();

            Speaker::insert($speakersToCreate);
            $meeting->update(['number_of_speakers' => $uniqueSpeakersNames->count()]);
        }

        $uniqueCaptions = [];
        $timeBuffer = 5000;
        foreach ($allCaptions as $caption) {
            if (!isset($caption['speaker']) || !isset($caption['text']) || !isset($caption['clientTimestamp'])) {
                Log::warning("Skipping malformed caption in merge process: " . json_encode($caption));
                continue;
            }

            $speaker = $caption['speaker'];
            $text = $caption['text'];
            $clientTimestamp = $caption['clientTimestamp'];
            $contentToHash = $speaker . '::' . $text;
            $textHash = hash('sha256', $contentToHash);

            $isDuplicate = false;
            foreach ($uniqueCaptions as $key => $existingCaption) {
                $hashMatches = ($existingCaption['text_hash'] === $textHash);
                $timeMatches = abs($existingCaption['clientTimestamp'] - $clientTimestamp) <= $timeBuffer;

                if ($hashMatches && $timeMatches) {
                    if (strlen($text) > strlen($existingCaption['text'])) {
                        $uniqueCaptions[$key] = [
                            'speaker' => $speaker,
                            'text' => $text,
                            'clientTimestamp' => $clientTimestamp,
                            'text_hash' => $textHash
                        ];
                    }
                    $isDuplicate = true;
                    break;
                }
            }


            if (!$isDuplicate) {
                $uniqueCaptions[] = [
                    'speaker' => $speaker,
                    'text' => $text,
                    'clientTimestamp' => $clientTimestamp,
                    'text_hash' => $textHash
                ];
            }
        }

        usort($uniqueCaptions, fn($a, $b) => $a['clientTimestamp'] - $b['clientTimestamp']);

        $finalContent = collect($uniqueCaptions)
            ->map(fn($c) => "[{$c['speaker']}]: {$c['text']}")
            ->join("\n\n");

        $transcript = Transcript::updateOrCreate(
            ['meeting_id' => $meeting->id],
            ['content' => $finalContent]
        );

        try {
            $client = new Client();
            $userIds = $meeting->users()->pluck('users.id')->toArray();
            foreach ($userIds as $userId) {
                $response = $client->post('http://127.0.0.1:8005/ingest', [
                    'json' => [
                        'user_id' => $userId,
                        'content' => $finalContent,
                    ],
                ]);

                if ($response->getStatusCode() === 200) {
                    Log::info("Successfully ingested transcript for user {$userId} to GRAG.");
                } else {
                    Log::error("Failed to ingest transcript to GRAG for user {$userId}. Status: {$response->getStatusCode()}, Response: {$response->getBody()}");
                }
            }
        } catch (\Exception $e) {
            Log::error("Error ingesting to GRAG: {$e->getMessage()}, Trace: {$e->getTraceAsString()}");
            throw $e;
        }

        // Return a success message and the meeting ID for the frontend to use
        return response()->json(['message' => 'Transcript finalized successfully.', 'meetingId' => $meetId], 200);
    }


    public function uploadRawCaptionFile(Request $request): \Illuminate\Http\JsonResponse
    {
        $user = $request->user();
        $request->validate([
            'meetingId' => 'required|string|max:255',
            'transcriptArray' => 'required|array',
            'transcriptArray.*.speaker'      => 'required|string|max:255',
            'transcriptArray.*.text'         => 'required|string',
            'transcriptArray.*.clientTimestamp' => 'required|integer',
        ]);

        $meetingId = $request->input('meetingId');
        $transcriptArray = $request->input('transcriptArray');

        try {
            // Ensure the meeting exists or create it
            $meeting = Meeting::firstOrCreate(
                ['meet_id' => $meetingId],
                ['title' => 'Unnamed Meeting - ' . $meetingId, 'meeting_date' => now()]
            );
            $meeting->users()->syncWithoutDetaching([$user->id]);

            // Store the raw caption array as a single file (JSON blob)
            $captionFile = new CaptionFile();
            $captionFile->user_id = $user->id;
            $captionFile->meeting_id = $meetingId;
            $captionFile->raw_captions = $transcriptArray;
            $captionFile->save();

            Log::info("Raw caption file uploaded for user {$user->id}, meeting {$meetingId}.");
            return response()->json(['message' => 'Raw transcript file uploaded successfully.'], 200);
        } catch (\Exception $e) {
            Log::error("Error uploading raw transcript file for user {$user->id}: " . $e->getMessage());
            return response()->json(['message' => 'Failed to upload raw transcript file.'], 500);
        }
    }
}
