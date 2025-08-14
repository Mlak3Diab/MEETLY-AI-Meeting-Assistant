<?php
namespace App\Services;

use OpenAI; // The official client from openai-php/client
use Illuminate\Support\Facades\Log;

class TaskExtractionService
{
    protected $openAIClient;

    public function __construct()
    {
        // Get the API key from the .env file
        $apiKey = env('OPENAI_API_KEY');
        if (!$apiKey) {
            throw new \Exception("OPENAI_API_KEY is not set in the .env file.");
        }
        $this->openAIClient = OpenAI::client($apiKey);
    }

    public function extractTasksFromTranscript(string $transcriptContent): array
    {
        try {
            $response = $this->openAIClient->chat()->create([
                'model' => 'gpt-4o-mini', // or 'gpt-3.5-turbo' for cheaper testing
                'messages' => [
                    ['role' => 'system', 'content' => 'You are a helpful assistant that extracts tasks from meeting transcripts.'],
                    ['role' => 'user', 'content' => "From the following meeting transcript, identify and extract action items or tasks assigned to specific individuals.
                     For each task, identify the 'task_description', the 'assigned_to' person,
                      and an optional 'deadline'. If a person's name is not explicitly mentioned,
                      assign the task to 'General'. Provide the output as a JSON array of objects.
                      Do not include any other text or explanation. If no tasks are found,
                       return an empty JSON array [].
                       \n\nTranscript:\n" . $transcriptContent],
                ],
                'temperature' => 0.2, // Lower temperature for more consistent, factual output
            ]);

            $responseContent = $response->choices[0]->message->content;
            $tasks = json_decode($responseContent, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error("Failed to decode JSON from LLM: " . json_last_error_msg());
                Log::error("LLM Response: " . $responseContent);
                return [];
            }

            return $tasks;
        } catch (\Exception $e) {
            Log::error("Error communicating with LLM API: " . $e->getMessage());
            return [];
        }
    }
}
