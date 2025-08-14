<?php
namespace App\Http\Controllers;
use App\Models\Task;
use App\Services\GoogleCalendarService;
use App\Services\TaskExtractionService;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Meeting;
use App\Models\CaptionFile;
use App\Models\Transcript;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CaptionController extends Controller
{
    protected $taskExtractionService;

    public function __construct(TaskExtractionService $taskExtractionService)
    {
        $this->taskExtractionService = $taskExtractionService;
    }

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
        foreach ($captionFileRecords as $record) {
            $allCaptions = $allCaptions->merge($record->raw_captions);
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

        $extractedTasks = $this->taskExtractionService->extractTasksFromTranscript($finalContent);
        foreach ($extractedTasks as $taskData) {
            Task::create([
                'meeting_id' => $meeting->id,
                'task_description' => $taskData['task_description'] ?? null,
                'assigned_to' => $taskData['assigned_to'] ?? null,
                'deadline' => $taskData['deadline'] ?? null,
                'raw_ai_data' => $taskData // Store the full AI output for auditing
            ]);
        }
        $calendarService = new GoogleCalendarService();

        $assignedUser = User::where('name', $taskData['assigned_to'])->first();

            if ($assignedUser && $assignedUser->google_access_token && $taskData['deadline']) {
                $calendarService->addTaskToCalendar(
                    $assignedUser,
                    $taskData['task_description'],
                    "Added automatically from meeting: {$meeting->title}",
                    $taskData['deadline']
                );
            }



        Log::info("Extracted tasks for meeting {$meetId}: " . json_encode($extractedTasks));

        return response()->json(['message' => 'Transcript finalized and tasks extracted successfully.', 'transcript_id' => $transcript->id], 200);
    }


    public function getFinalTranscript(string $meetId)
    {
        $transcript = Transcript::where('meeting_id', $meetId)->first();

        if (!$transcript) {
            return response()->json(['message' => 'Final transcript not found for this meeting.'], 404);
        }

        return response()->json([
            'meeting_id' => $transcript->meeting_id,
            'content' => $transcript->content,
        ]);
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
