<?php
//namespace App\Http\Controllers;
//
//use App\Services\TaskExtractionService;
//use App\Services\GoogleCalendarService;
//use App\Models\Meeting;
//use App\Models\Task;
//use App\Models\Transcript;
//use Illuminate\Http\Request;
//use Illuminate\Support\Facades\Log;
//use Illuminate\Support\Facades\DB;
//use Illuminate\Support\Facades\Auth;
//
//class TaskController extends Controller
//{
//    protected $taskExtractionService;
//
//    public function __construct(TaskExtractionService $taskExtractionService)
//    {
//        $this->taskExtractionService = $taskExtractionService;
//    }
//
//    /**
//     * This endpoint handles the entire process:
//     * 1. Fetches the final transcript.
//     * 2. Sends the transcript to the Python agent for task extraction.
//     * 3. Saves the extracted tasks to the database.
//     * 4. Creates calendar events for the extracted tasks.
//     *
//     * It is triggered by the user from the frontend.
//     */
//    public function processAndCreateEvents(string $meetId): \Illuminate\Http\JsonResponse
//    {
//        $user = Auth::user();
//        if (!$user->google_access_token) {
//            return response()->json(['message' => 'User not connected to Google Calendar.'], 400);
//        }
//
//        $transcript = Transcript::where('meeting_id', $meetId)->first();
//        if (!$transcript) {
//            return response()->json(['message' => 'Transcript not found to send to agent.'], 404);
//        }
//
//        try {
//            // Step 1: Send transcript to Python Agent for extraction
//            $extractedTasksData = $this->taskExtractionService->extractTasksFromTranscript($transcript->content);
//
//            if (empty($extractedTasksData)) {
//                return response()->json([
//                    'message' => 'No tasks were extracted by the AI agent.',
//                    'co' => $transcript->content
//                ], 200);
//            }
//
//            // Step 2 & 3: Save tasks to the database and prepare for calendar creation
//            $tasksToCreateEvents = [];
//            foreach ($extractedTasksData as $taskData) {
//                // Here we can check if the person mentioned in the task exists in the meeting
//                // For now, we assume the user is the only one who receives a calendar event.
//                // In the future, you can implement the 'kg' logic here.
//
//                $task = Task::create([
//                    'meeting_id' => $meetId,
//                    'task_description' => $taskData['task_description'] ?? null,
//                    'assigned_to' => $taskData['assigned_to'] ?? null,
//                    'deadline' => $taskData['deadline'] ?? null,
//                    'raw_ai_data' => json_encode($taskData)
//                ]);
//
//                // Add this task to the list for calendar creation
//                $tasksToCreateEvents[] = $task;
//            }
//
//            // Step 4: Create calendar events using the GoogleCalendarService
//            $googleCalendarService = new GoogleCalendarService(
//                $user->google_access_token,
//                $user->google_refresh_token
//            );
//
//            $createdEvents = [];
//            foreach ($tasksToCreateEvents as $task) {
//                $event = $googleCalendarService->createEvent([
//                    'task_description' => $task->task_description,
//                    'assigned_to' => $task->assigned_to,
//                    'deadline' => $task->deadline,
//                    'attendee_email' => $user->email, // Assign to the current user
//                ]);
//
//                if ($event) {
//                    $createdEvents[] = $event->getHtmlLink();
//                    $task->is_completed = true;
//                    $task->save();
//                }
//            }
//
//            Log::info("Tasks extracted and calendar events created successfully for meeting {$meetId}.");
//            return response()->json([
//                'message' => 'Tasks extracted and added to Google Calendar successfully.',
//                'events_links' => $createdEvents
//            ], 200);
//
//        } catch (\Exception $e) {
//            Log::error("Error processing tasks for meeting {$meetId}: " . $e->getMessage());
//            return response()->json(['message' => 'Failed to process tasks with AI agent and create calendar events.'], 500);
//        }
//    }
//}


namespace App\Http\Controllers;

use App\Services\TaskExtractionService;
use App\Models\Transcript;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    protected $taskExtractionService;

    public function __construct(TaskExtractionService $taskExtractionService)
    {
        $this->taskExtractionService = $taskExtractionService;
    }

    public function processAndCreateEvents(string $meetId): \Illuminate\Http\JsonResponse
    {
        $user = Auth::user();
        if (!$user->google_access_token || !$user->google_refresh_token) {
            return response()->json(['message' => 'User not fully connected to Google Calendar.'], 400);
        }

        $transcript = Transcript::where('meeting_id', $meetId)->first();
        if (!$transcript) {
            return response()->json(['message' => 'Transcript not found.'], 404);
        }

        try {
            // FIX: Pass the user's tokens to the service
            $agentResponse = $this->taskExtractionService->extractAndCreateTasks(
                $transcript->content,
                $user->google_access_token,
                $user->google_refresh_token
            );

            if ($agentResponse) {
                Log::info("Python agent successfully processed tasks for meeting {$meetId}.");
                return response()->json([
                    'message' => 'Agent processing complete.',
                    'agent_summary' => $agentResponse // This is the summary from the AI
                ], 200);
            } else {
                return response()->json(['message' => 'The AI agent failed to process the request or found no tasks.'], 500);
            }

        } catch (\Exception $e) {
            Log::error("Error in processAndCreateEvents for meeting {$meetId}: " . $e->getMessage());
            return response()->json(['message' => 'An internal server error occurred.'], 500);
        }
    }
}

