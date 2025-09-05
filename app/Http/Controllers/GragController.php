<?php

namespace App\Http\Controllers;

use App\Models\ChatHistory;
use GuzzleHttp\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GragController extends Controller
{
    public function askGrag(Request $request): JsonResponse
    {
        $user = $request->user();
        $request->validate([
            'question' => 'required|string',
        ]);

        $question = $request->input('question');

        try {
            $client = new Client();
            $response = $client->post('http://127.0.0.1:8005/query', [
                'json' => [
                    'question' => $question,
                    'user_id' => $user->id,
                ],
            ]);

            $gragResponse = json_decode($response->getBody(), true);
            $answer = $gragResponse['answer'] ?? 'No answer provided by GRAG.';

            ChatHistory::create([
                'user_id' => $user->id,
                'question' => $question,
                'answer' => $answer,
            ]);

            return response()->json([
                'message' => 'Question processed successfully.',
                'question' => $question,
                'answer' => $answer,
            ], 200);
        } catch (\Exception $e) {
            Log::error("Error processing GRAG question for user {$user->id}: {$e->getMessage()}");
            return response()->json(['message' => 'Failed to process question.'], 500);
        }
    }

    public function getChatHistory(Request $request): JsonResponse
    {
        $user = $request->user();

        try {
            $chatHistory = ChatHistory::where('user_id', $user->id)
                ->select('id', 'question', 'answer', 'created_at')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'message' => 'Chat history retrieved successfully.',
                'chat_history' => $chatHistory,
            ], 200);
        } catch (\Exception $e) {
            Log::error("Error retrieving chat history for user {$user->id}: {$e->getMessage()}");
            return response()->json(['message' => 'Failed to retrieve chat history.'], 500);
        }
    }
}
