<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TaskExtractionService
{
    /**
     * Sends transcript to the Python agent and expects a structured array back.
     * The array should contain a summary and a list of created tasks.
     *
     * @param string $transcriptContent
     * @param string $accessToken
     * @param string $refreshToken
     * @return array|null
     */
    public function extractAndCreateTasks(string $transcriptContent, string $accessToken, string $refreshToken): ?array
    {
        try {
            $response = Http::timeout(180)->post('http://127.0.0.1:5000/run_agent', [
                'transcript' => $transcriptContent,
                'access_token' => $accessToken,
                'refresh_token' => $refreshToken,
            ]);

            if ($response->successful()) {
                // The agent now returns a JSON object under the 'result' key,
                // which Laravel's ->json() method decodes into an associative array.
                return $response->json('result');
            }

            Log::error("Failed to process tasks with Python agent. Status: " . $response->status() . " Body: " . $response->body());
            return null;

        } catch (\Exception $e) {
            Log::error("Error communicating with Python agent: " . $e->getMessage());
            return null;
        }
    }
}
