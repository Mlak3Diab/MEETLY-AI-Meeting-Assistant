<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
class AuthService
{

    public function registerUser(array $data): string
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
        $user->sendEmailVerificationNotification();
        $token = $user->createToken('auth-token')->plainTextToken;

        return $token;
    }


    public function loginUser(array $credentials)
    {
        if (Auth::attempt($credentials)) {
            $user = Auth::user();
            if ($user->hasVerifiedEmail()) {
                $user->tokens()->delete();
                $token = $user->createToken('auth-token')->plainTextToken;

                return $token;
        }}

        return null;
    }
}
