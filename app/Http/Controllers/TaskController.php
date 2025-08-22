<?php

namespace App\Http\Controllers;

use App\Services\TaskExtractionService;
use App\Models\Transcript;
use App\Models\Task; // <-- Make sure to import the Task model
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    protected $taskExtractionService;

    public function __construct(TaskExtractionService $taskExtractionService)
    {
        $this->taskExtractionService = $taskExtractionService;
    }

    /**
     * Processes a transcript to extract tasks, create Google Calendar events via an agent,
     * and then saves the extracted tasks to the local database.
     *
     * @param string $meetId
     * @return JsonResponse
     */
    public function processAndCreateEvents(string $meetId): JsonResponse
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
            // Call the service to interact with the Python agent.
            // The response is expected to be an array with 'summary' and 'created_tasks'.
            $agentResponse = $this->taskExtractionService->extractAndCreateTasks(
                $transcript->content,
                $user->google_access_token,
                $user->google_refresh_token
            );

            // Check if the agent responded and returned a list of tasks.
            if ($agentResponse && !empty($agentResponse['created_tasks']) && is_array($agentResponse['created_tasks'])) {

                // --- THIS IS THE NEW LOGIC TO SAVE TASKS ---
                // Loop through the tasks returned by the agent and save them.
                foreach ($agentResponse['created_tasks'] as $taskData) {
                    Task::create([
                        'meeting_id' => $meetId,
                        'task_description' => $taskData['task_description'] ?? 'No description provided',
                        'assigned_to' => $user->id,
                        'deadline' => $taskData['deadline_iso'] ?? null, // Save the ISO date string
                        'raw_ai_data' => json_encode($taskData),
                        // 'assigned_to' can be added here if the agent extracts it in the future
                    ]);
                }

                Log::info("Python agent successfully processed tasks for meeting {$meetId} and they were saved to the database.");
                return response()->json([
                    'message' => 'Agent processing complete and tasks saved.',
                    'agent_summary' => $agentResponse['summary'] ?? 'Tasks were created successfully.'
                ], 200);

            } else {
                // This case handles when the agent runs but finds no tasks or fails to return the correct structure.
                Log::warning("Agent ran for meeting {$meetId} but returned no tasks to save.", ['response' => $agentResponse]);
                return response()->json([
                    'message' => 'The AI agent did not return any tasks to save.',
                    'agent_summary' => $agentResponse['summary'] ?? 'No actionable tasks were found or an error occurred in the agent.'
                ], 200); // We return 200 because the process didn't crash, it just found nothing.
            }

        } catch (\Exception $e) {
            Log::error("Error in processAndCreateEvents for meeting {$meetId}: " . $e->getMessage());
            return response()->json(['message' => 'An internal server error occurred while processing tasks.'], 500);
        }
    }
}
