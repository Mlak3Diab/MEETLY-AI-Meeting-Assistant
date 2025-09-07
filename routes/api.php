<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CaptionController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\GragController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\TaskController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public routes (Auth)
use App\Http\Controllers\VerificationController;



Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/google/oauth/callback', [GoogleAuthController::class, 'handleGoogleCallback']);
// New public route to verify the linking code
Route::post('/verify-linking-code', [AuthController::class, 'verifyLinkingCode']);

// Protected routes (Auth required)
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user/meetings', [MeetingController::class, 'getUserMeetings']);
    Route::put('/meetings/{meeting}', [MeetingController::class, 'updateTitleMeeting']);
    Route::delete('/meetings/{meeting}', [MeetingController::class, 'deleteMeeting']);
    // AI & Transcription Routes
    Route::post('/upload-raw-caption-file', [CaptionController::class, 'uploadRawCaptionFile']);
    Route::post('/upload-caption-file', [CaptionController::class, 'uploadCaptionFile']);

    // Heartbeat System for meeting status
    Route::post('/meetings/heartbeat/{meetId}', [MeetingController::class, 'heartbeat']);
    Route::post('/tasks/process-and-create/{meetId}', [TaskController::class, 'processAndCreateEvents']);
    // Google Calendar OAuth Routes
    Route::get('/google/connect', [GoogleAuthController::class, 'redirectToGoogle'])->name('google.connect');
    //gets
    Route::get('/meetings/details/{meeting}', [MeetingController::class, 'getDetailsMeeting']);
    Route::get('/meetings/summary/{meeting}', [MeetingController::class, 'getSummary']);
    Route::get('/meetings/transcript/{meeting}', [MeetingController::class, 'getTranscript']);
    Route::post('/ask-grag', [GragController::class, 'askGrag']);
    Route::get('/chat-history', [GragController::class, 'getChatHistory']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});
