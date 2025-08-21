<?php
namespace App\Services;

use Google\Client;
use Google\Service\Calendar;
use Google\Service\Calendar\Event;
use Google\Service\Calendar\EventDateTime;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use Carbon\Carbon;

class GoogleCalendarService
{
    protected $client;

    public function __construct(string $accessToken, string $refreshToken = null)
    {
        $this->client = new Client();
        $this->client->setClientId(env('GOOGLE_CLIENT_ID'));
        $this->client->setClientSecret(env('GOOGLE_CLIENT_SECRET'));
        $this->client->setRedirectUri(env('GOOGLE_REDIRECT_URI'));

        $this->client->setAccessToken($accessToken);
        if ($refreshToken) {
            $this->client->setRefreshToken($refreshToken);
        }

        // If the token is expired, refresh it
        if ($this->client->isAccessTokenExpired()) {
            $this->client->fetchAccessTokenWithRefreshToken($refreshToken);
        }
    }

    public function createEvent(array $taskData): ?Event
    {
        try {
            $service = new Calendar($this->client);

            $startDateTime = $this->parseDeadline($taskData['deadline']);
            $endDateTime = Carbon::parse($startDateTime)->addHour()->toIso8601String();

            $event = new Event([
                'summary' => $taskData['task_description'],
                'description' => 'Assigned to: ' . $taskData['assigned_to'],
                'start' => new EventDateTime([
                    'dateTime' => $startDateTime,
                    'timeZone' => 'Europe/Amsterdam',
                ]),
                'end' => new EventDateTime([
                    'dateTime' => $endDateTime,
                    'timeZone' => 'Europe/Amsterdam',
                ]),
                'attendees' => [
                    ['email' => $taskData['attendee_email']],
                ],
            ]);

            $calendarId = 'primary';
            $newEvent = $service->events->insert($calendarId, $event);

            Log::info("Calendar event created for task: " . $taskData['task_description']);
            return $newEvent;
        } catch (\Exception $e) {
            Log::error("Failed to create Google Calendar event: " . $e->getMessage());
            return null;
        }
    }

    private function parseDeadline(string $deadline): string
    {
        // Simple logic to parse natural language deadline
        // You can make this more robust with a dedicated library if needed
        if (str_contains(strtolower($deadline), 'today')) {
            return Carbon::now()->toIso8601String();
        }
        if (str_contains(strtolower($deadline), 'tomorrow')) {
            return Carbon::now()->addDay()->toIso8601String();
        }
        if (str_contains(strtolower($deadline), 'end of the week')) {
            return Carbon::now()->endOfWeek()->toIso8601String();
        }

        try {
            return Carbon::parse($deadline)->toIso8601String();
        } catch (\Exception $e) {
            return Carbon::now()->toIso8601String();
        }
    }
}
