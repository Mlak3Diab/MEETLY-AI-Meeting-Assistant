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
            $chatHistory = ChatHistory::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->take(3)
                ->get()
                ->map(function ($entry) {
                    return "Question: {$entry->question}\nAnswer: {$entry->answer}";
                })
                ->implode('\n\n');

            $prompt = <<<EOT
You are a question rephraser. Given a user's question and their recent chat history, rephrase or grammatically correct the question to make it clearer and more complete, using only the context from the chat history. Do not add external information. If the question is clear and grammatically correct, return it unchanged.

Current Question: {$question}

Chat History:
{$chatHistory}

Rephrased Question:
EOT;

            $geminiClient = new Client();
            $geminiResponse = $geminiClient->post('https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent', [
                'json' => [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt]
                            ]
                        ]
                    ]
                ],
                'headers' => [
                    'x-goog-api-key' => env('GOOGLE_API_KEY_KG'),
                ],
            ]);

            $geminiData = json_decode($geminiResponse->getBody(), true);
            $rephrasedQuestion = $geminiData['candidates'][0]['content']['parts'][0]['text'] ?? $question;

            $client = new Client();
            $response = $client->post('http://127.0.0.1:8005/query', [
                'json' => [
                    'question' => $rephrasedQuestion,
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
                'rephrased_question' => $rephrasedQuestion,
                'answer' => $answer,
            ], 200);
        } catch (\Exception $e) {
            Log::error("Error processing GRAG question for user {$user->id}: {$e->getMessage()}");
            return response()->json(['message' => 'The model is overloaded. Please try again later.'], 500);
        }
    }

    public function getChatHistory(Request $request): JsonResponse
    {
        $user = $request->user();

        try {
            $chatHistory = ChatHistory::where('user_id', $user->id)
                ->select('id', 'question', 'answer', 'created_at')
                ->orderBy('created_at', 'asc')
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
