<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\AuthService;
use App\Http\Responses\Response;
use Illuminate\Http\JsonResponse;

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

        return Response::success('User registered successfully!', $user, 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $token = $this->authService->loginUser($request->validated());

        if ($token) {
            return Response::success('Login successful!', ['token' => $token]);
        }

        return Response::error('Invalid credentials.', 401);
    }
}
