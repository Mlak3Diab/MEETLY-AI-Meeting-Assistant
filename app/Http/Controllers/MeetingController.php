<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateMeetingTitleRequest;
use App\Http\Resources\MeetingResource;
use App\Models\Meeting;
use App\Services\MeetingService;
use App\Http\Responses\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class MeetingController extends Controller
{
    protected $meetingService;

    public function __construct(MeetingService $meetingService)
    {
        $this->meetingService = $meetingService;
    }

    /**
     * Get all meetings for the authenticated user.
     *
     * @return JsonResponse
     */
    public function getUserMeetings(): JsonResponse
    {
        $user = auth()->user();

        if (!$user) {
            return Response::error('User not authenticated.', 401);
        }

        $meetings = $this->meetingService->getUserMeetings($user);

        return Response::success('Meetings retrieved successfully!', MeetingResource::collection($meetings));
    }

    /**
     * Update a specific meeting's title.
     *
     * @param UpdateMeetingTitleRequest $request
     * @param Meeting $meeting
     * @return JsonResponse
     */
    public function updateTitleMeeting(UpdateMeetingTitleRequest $request, Meeting $meeting): JsonResponse
    {
        $updatedMeeting = $this->meetingService->updateMeetingTitle($meeting, $request->input('title'));

        return Response::success('Meeting title updated successfully!', new MeetingResource($updatedMeeting));
    }

    /**
     * Delete a specific meeting.
     *
     * @param Meeting $meeting
     * @return JsonResponse
     */
    public function deleteMeeting(Meeting $meeting): JsonResponse
    {
        $isDeleted = $this->meetingService->deleteMeeting($meeting);

        if ($isDeleted) {
            return Response::success('Meeting deleted successfully!');
        }

        return Response::error('Failed to delete meeting.', 500);
    }
    public function heartbeat(string $meetId): \Illuminate\Http\JsonResponse
    {
        $user = Auth::user();

        // Find or create the meeting based on meetId
        $meeting = Meeting::firstOrCreate(
            ['meet_id' => $meetId],
            [
                'title' => 'Unnamed Meeting - ' . $meetId,
                'meeting_date' => now(),
            ]
        );

        // This ensures the user is linked to the meeting
        $meeting->users()->syncWithoutDetaching([$user->id]);

        // Update the last heartbeat timestamp
        $meeting->last_heartbeat_at = now();
        $meeting->save();

        Log::info("Heartbeat received for meeting {$meetId} from user {$user->id}.");
        return response()->json(['message' => 'Heartbeat received.'], 200);
    }

    public function getMeetingStatus(string $meetId): \Illuminate\Http\JsonResponse
    {
        $meeting = Meeting::where('meet_id', $meetId)->first();

        if (!$meeting) {
            return response()->json(['status' => 'not_found'], 404);
    }

    if (
        $meeting->last_heartbeat_at &&
        $meeting->last_heartbeat_at < now()->subSeconds(60) &&
        $meeting->status !== 'complete'
    ) {
        $meeting->status = 'complete';
        $meeting->save();

        Log::info("Meeting {$meetId} marked as 'complete' via status check due to inactivity.");
    }

    return response()->json([
        'status' => $meeting->status,
        'message' => $meeting->status === 'active'
            ? 'in progress, you can join with url'
            : 'finished',
        'url' => 'https://meet.google.com/'.$meeting->meet_id,
    ], 200);
}
}
