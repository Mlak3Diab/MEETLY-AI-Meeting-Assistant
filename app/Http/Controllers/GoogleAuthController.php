<?php

namespace App\Http\Controllers;

use Google\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class GoogleAuthController extends Controller
{
    private function getGoogleClient()
{
    $client = new Client();
    $client->setClientId(env('GOOGLE_CLIENT_ID'));
    $client->setClientSecret(env('GOOGLE_CLIENT_SECRET'));
    $client->setRedirectUri(env('GOOGLE_REDIRECT_URI'));
    $client->setScopes([
        'https://www.googleapis.com/auth/calendar',
        'https://www.googleapis.com/auth/calendar.events',
    ]);
    $client->setAccessType('offline');
    $client->setPrompt('consent');
    return $client;
}

    public function redirectToGoogle()
    {
        $client = $this->getGoogleClient();
        $authUrl = $client->createAuthUrl();

        return response()->json(['auth_url' => $authUrl]);
    }

    public function handleGoogleCallback(Request $request)
    {
        $client = $this->getGoogleClient();
        $authCode = $request->input('code');

        if (!$authCode) {
            return response()->json(['message' => 'Authentication failed.'], 400);
        }

        try {
            $accessToken = $client->fetchAccessTokenWithAuthCode($authCode);

            if (isset($accessToken['error'])) {
                return response()->json(['message' => 'Failed to get access token', 'error' => $accessToken['error']], 400);
            }

            $refreshToken = $client->getRefreshToken();

            // بدلاً من Auth::user()، نجيب المستخدم من الـ API Token (لو فيه Authorization header)
            $user = $request->user();
            if (!$user) {
                return response()->json(['message' => 'Unauthenticated'], 401);
            }

            // حفظ التوكنات بالمستخدم
            $user->google_access_token = $accessToken['access_token'];
            $user->google_refresh_token = $refreshToken;
            $user->google_token_expires_at = now()->addSeconds($accessToken['expires_in']);
            $user->save();

            return response()->json([
                'message' => 'Successfully connected to Google Calendar!',
                'google_access_token' => $accessToken['access_token'],
                'google_refresh_token' => $refreshToken,
                'expires_in' => $accessToken['expires_in']
            ], 200);

        } catch (\Exception $e) {
            Log::error('Google OAuth callback error: ' . $e->getMessage());
            return response()->json(['message' => 'Something went wrong during authentication. Please try again.'], 500);
        }
    }
}
