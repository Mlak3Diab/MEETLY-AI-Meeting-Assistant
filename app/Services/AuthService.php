<?php

namespace App\Services;

use App\Mail\LinkingCodeNotification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class AuthService
{

    public function registerUser(array $data): string
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
        $linkingCode = Str::random(16);
        $user->linking_code = $linkingCode;
        $user->linking_code_expires_at = Carbon::now()->addMinutes(10); // Code expires in 10 minutes
        $user->save();
        $user->sendEmailVerificationNotification();
        Log::info("Linking code generated and saved for user {$user->id}. Code: {$linkingCode}");

        Mail::to($user->email)->send(new LinkingCodeNotification($linkingCode));

        Log::info("Linking code generated and sent to user {$user->id}.");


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
    public function verifyLinkingCode(string $linkingCode)
    {
        $user = User::where('linking_code', $linkingCode)->first();
        if ($user) {
            //same token not another
            $token = $user->createToken('extension-token')->plainTextToken;
            //why
            $user->linking_code = null;
            $user->save();
            return $token;
        }
        return null;
    }
}
