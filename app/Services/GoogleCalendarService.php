<?php
namespace App\Services;

use Google_Client;
use Google_Service_Calendar;
use Google_Service_Calendar_Event;
use Carbon\Carbon;
use App\Models\User;

class GoogleCalendarService
{
    protected function getClient(User $user): ?Google_Client
    {
        if (!$user->google_access_token || !$user->google_refresh_token) {
            return null;
        }

        $client = new Google_Client();
        $client->setClientId(env('GOOGLE_CLIENT_ID'));
        $client->setClientSecret(env('GOOGLE_CLIENT_SECRET'));
        $client->setAccessToken([
            'access_token' => $user->google_access_token,
            'refresh_token' => $user->google_refresh_token,
            'expires_in' => Carbon::now()->diffInSeconds($user->google_token_expires_at),
            'created' => time()
        ]);

        if ($client->isAccessTokenExpired()) {
            $client->fetchAccessTokenWithRefreshToken($user->google_refresh_token);
            $token = $client->getAccessToken();
            $user->google_access_token = $token['access_token'];
            $user->google_token_expires_at = now()->addSeconds($token['expires_in']);
            $user->save();
        }

        return $client;
    }

    public function addTaskToCalendar(User $user, string $title, ?string $description, ?string $date)
    {
        $client = $this->getClient($user);
        if (!$client) return false;

        $calendarService = new Google_Service_Calendar($client);

        $event = new Google_Service_Calendar_Event([
            'summary' => $title,
            'description' => $description ?? '',
            'start' => [
                'dateTime' => Carbon::parse($date)->setTime(10, 0)->toIso8601String(),
                'timeZone' => 'Europe/Amsterdam',
            ],
            'end' => [
                'dateTime' => Carbon::parse($date)->setTime(11, 0)->toIso8601String(),
                'timeZone' => 'Europe/Amsterdam',
            ],
        ]);

        $calendarService->events->insert('primary', $event);
        return true;
    }
}
