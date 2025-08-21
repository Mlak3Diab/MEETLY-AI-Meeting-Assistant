<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth; // <-- Import Auth facade

class TaskExtractionService
{
    // FIX: The method now expects the user's tokens
    public function extractAndCreateTasks(string $transcriptContent, string $accessToken, string $refreshToken): ?string
    {
        try {
            // FIX: Add the user's tokens to the request payload
            $response = Http::timeout(120)->post('http://localhost:5000/run_agent', [
                'transcript' => $transcriptContent,
                'access_token' => $accessToken,
                'refresh_token' => $refreshToken,
            ]);

            if ($response->successful()) {
                // The Python agent now returns a final summary string in result['result']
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
