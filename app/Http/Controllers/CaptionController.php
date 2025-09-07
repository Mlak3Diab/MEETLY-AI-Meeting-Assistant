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
use Illuminate\Support\Str;
use App\Models\Summary;
use Illuminate\Support\Facades\Http;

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

    public function uploadCaptionFile(Request $request): \Illuminate\Http\JsonResponse
    {
        $user = $request->user();

        // 1. التحقق من صحة الطلب
        $request->validate([
            'captionFile' => 'required|file|mimes:txt|max:2048',
            'meetingId' => 'nullable|string|max:255',
        ]);

        $file = $request->file('captionFile');
        $meetingIdFromRequest = $request->input('meetingId');

        try {
            $meetingId = $meetingIdFromRequest ?? 'meeting-' . Str::uuid()->toString();

            $meeting = Meeting::firstOrCreate(
                ['meet_id' => $meetingId],
                [
                    'title' => 'Unnamed Meeting - ' . $meetingId,
                    'meeting_date' => now(),
                    'last_heartbeat_at' => now(),
                    'duration' => 10,
                    'status' => 'complete',
                ]
            );

            if (!$meeting->wasRecentlyCreated) {
                $meeting->update([
                    'last_heartbeat_at' => now(),
                    'duration' => 10,
                    'status' => 'complete',
                ]);
            }

            $meeting->users()->syncWithoutDetaching([$user->id]);

            // 2. قراءة محتوى الملف وتخزينه في جداول CaptionFile و Transcript
            $fileContents = $file->get();
            $captionFile = new CaptionFile();
            $captionFile->user_id = $user->id;
            $captionFile->meeting_id = $meetingId;
            $captionFile->raw_captions = $fileContents;
            $captionFile->save();

            $transcript = Transcript::updateOrCreate(
                ['meeting_id' => $meeting->id],
                ['content' => $fileContents]
            );

            try {
                $summarizerUrl = env('SUMMARIZER_API_URL');
                if (!$summarizerUrl) {
                    Log::error("SUMMARIZER_API_URL is not set in the environment.");
                } else {
                    Log::info("Attempting to connect to: " . $summarizerUrl);
                    $response = Http::timeout(120)->post($summarizerUrl, [
                        'transcript' => $fileContents,
                    ]);

                    if ($response->successful()) {
                        $summaryText = $response->json('summary');

                        // حفظ الملخص في جدول summaries
                        $meeting->summaries()->updateOrCreate(
                            ['meeting_id' => $meeting->id],
                            ['summary_text' => $summaryText]
                        );
                        Log::info("Successfully summarized and saved for meeting {$meetingId}.");
                    } else {
                        Log::error("Failed to summarize meeting {$meetingId}. Status: {$response->status()}. Body: {$response->body()}");
                    }
                }
            } catch (\Exception $e) {
                Log::error("Error with summarization API: " . $e->getMessage());
            }

            // 4. إرسال المحتوى إلى API الخارجي (GRAG)
            try {
                $client = new Client();
                $userIds = $meeting->users()->pluck('users.id')->toArray();
                foreach ($userIds as $userId) {
                    $response = $client->post('http://127.0.0.1:8005/ingest', [
                        'json' => [
                            'user_id' => $userId,
                            'content' => $fileContents,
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
            }

            Log::info("Caption file uploaded and transcript created for user {$user->id}, meeting {$meetingId}.");
            return response()->json(['message' => 'Caption file uploaded and transcript created successfully.', 'meetingId' => $meetingId], 200);

        } catch (\Exception $e) {
            Log::error("Error uploading caption file for user {$user->id}: " . $e->getMessage());
            return response()->json(['message' => 'Failed to upload caption file.'], 500);
        }
    }
}
