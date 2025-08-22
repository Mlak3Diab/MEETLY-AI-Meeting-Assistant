<?php

namespace App\Http\Controllers;

use App\Models\User;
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
        $client->setState(Auth::id());

        $authUrl = $client->createAuthUrl();

        return response()->json(['auth_url' => $authUrl]);
    }


    public function handleGoogleCallback(Request $request)
    {
        $userId = $request->input('state');
        if (!$userId) {
            return response()->json(['message' => 'Invalid state parameter.'], 400);
        }

        $user = User::find($userId);
        if (!$user) {
            return response()->json(['message' => 'User not found.'], 404);
        }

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

            $user->google_access_token = $accessToken['access_token'];
            $user->google_refresh_token = $refreshToken;
            $user->google_token_expires_at = now()->addSeconds($accessToken['expires_in']);
            $user->save();

            // return redirect('yourapp://google/success');
            return view('google_callback', ['status' => 'success']);
//            return response()->json([
//                'message' => 'Successfully connected to Google Calendar!',
//            ], 200);

        } catch (\Exception $e) {
            Log::error('Google OAuth callback error: ' . $e->getMessage());
            // return redirect('yourapp://google/failure');
            return response()->json(['message' => 'Something went wrong during authentication. Please try again.'], 500);
        }
    }
}
