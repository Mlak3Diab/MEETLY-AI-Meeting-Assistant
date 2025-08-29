<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\AuthService;
use App\Http\Responses\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->authService->registerUser($request->validated());

        return Response::success('Registration successful! Linking code has been sent! Please verify your email.', ['user' => $user], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $token = $this->authService->loginUser($request->validated());

        if ($token) {
            return Response::success('Login successful!', ['token' => $token]);
        }
        $user = \App\Models\User::where('email', $request->email)->first();
        if ($user && !$user->hasVerifiedEmail()) {
            return Response::error('Please verify your email address.', 403); // 403 Forbidden
        }

        return Response::error('Invalid credentials.', 401);
    }
    public function verifyLinkingCode(Request $request): JsonResponse
    {
        $request->validate(['linking_code' => 'required|string|size:16']);
        $token = $this->authService->verifyLinkingCode($request->input('linking_code'));

        if ($token) {
            return Response::success('Account linked successfully!', ['token' => $token]);

        }
        return Response::error('Invalid linking code.', 400);
    }
}
