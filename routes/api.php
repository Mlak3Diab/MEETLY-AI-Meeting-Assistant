<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CaptionController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\TaskController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public routes (Auth)
use App\Http\Controllers\VerificationController;



Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/google/callback', [GoogleAuthController::class, 'handleGoogleCallback']);

// Protected routes (Auth required)
Route::middleware('auth:sanctum')->group(function () {


    Route::get('/user/meetings', [MeetingController::class, 'getUserMeetings']);
    Route::put('/meetings/{meeting}', [MeetingController::class, 'updateTitleMeeting']);
    Route::delete('/meetings/{meeting}', [MeetingController::class, 'deleteMeeting']);

    // AI & Transcription Routes
    Route::post('/upload-raw-caption-file', [CaptionController::class, 'uploadRawCaptionFile']);
    Route::post('/finalize-transcript/{meetId}', [CaptionController::class, 'finalizeMeetingTranscript']);
    Route::get('/meetings/{meetId}/final-transcript', [CaptionController::class, 'getFinalTranscript']);

    // Heartbeat System for meeting status
    Route::post('/meetings/heartbeat/{meetId}', [MeetingController::class, 'heartbeat']);

    Route::get('/meetings/status/{meetId}', [MeetingController::class, 'getMeetingStatus']);

    // Task Agent Routes
   // Route::post('/tasks/process/{meetId}', [TaskController::class, 'processMeeting']);
    // The single, combined endpoint to process tasks and create calendar events
    Route::post('/tasks/process-and-create/{meetId}', [TaskController::class, 'processAndCreateEvents']);
    // Google Calendar OAuth Routes
    Route::get('/google/connect', [GoogleAuthController::class, 'redirectToGoogle'])->name('google.connect');

    Route::get('/user/extension-token', function (Request $request) {
        $user = $request->user();
        $token = $user->createToken('extension-token', ['upload'])->plainTextToken;
        return response()->json(['token' => $token], 200);
    });
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});
