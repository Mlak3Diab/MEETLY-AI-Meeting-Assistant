<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MeetingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public routes (Auth)
use App\Http\Controllers\VerificationController;



Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
//Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])->name('verification.verify');


// Protected routes (Auth required)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/user/meetings', [MeetingController::class, 'getUserMeetings']);
    Route::put('/meetings/{meeting}', [MeetingController::class, 'updateTitleMeeting']);
    Route::delete('/meetings/{meeting}', [MeetingController::class, 'deleteMeeting']);
});
