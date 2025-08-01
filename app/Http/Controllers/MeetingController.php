<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateMeetingTitleRequest;
use App\Http\Resources\MeetingResource;
use App\Models\Meeting;
use App\Services\MeetingService;
use App\Http\Responses\Response;
use Illuminate\Http\JsonResponse;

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
}
