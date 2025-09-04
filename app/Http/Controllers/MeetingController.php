<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateMeetingTitleRequest;
use App\Http\Resources\ActiveMeetingResource;
use App\Http\Resources\MeetingResource;
use App\Http\Resources\SummaryResource;
use App\Http\Resources\TranscriptResource;
use App\Models\Meeting;
use App\Services\MeetingService;
use App\Http\Responses\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class MeetingController extends Controller
{
    protected $meetingService;

    public function __construct(MeetingService $meetingService)
    {
        $this->meetingService = $meetingService;
    }




    public function getUserMeetings(Request $request): JsonResponse
    {
        $user = auth()->user();

        if (!$user) {
            return Response::error('User not authenticated.', 401);
        }

        // استرجاع كلمة البحث من الطلب
        $searchTerm = $request->query('search');

        // استدعاء خدمة الاجتماعات مع تمرير كلمة البحث
        $meetings = $this->meetingService->getUserMeetings($user, $searchTerm);

        $formattedMeetings = $meetings->map(function ($meeting) {
            if ($meeting->status === 'complete') {
                $details = $this->meetingService->getMeetingDetails($meeting);
                return new MeetingResource($details);
            } else {
                return new ActiveMeetingResource($meeting);
            }
        });

        return Response::success(
            'Meetings retrieved successfully!',
            $formattedMeetings
        );
    }
//    public function getUserMeetings(): JsonResponse
//    {
//        $user = auth()->user();
//
//        if (!$user) {
//            return Response::error('User not authenticated.', 401);
//        }
//
//        $meetings = $this->meetingService->getUserMeetings($user);
//
//        $formattedMeetings = $meetings->map(function ($meeting) {
//            if ($meeting->status === 'complete') {
//                $details = $this->meetingService->getMeetingDetails($meeting);
//                return new MeetingResource($details);
//            } else {
//                return new ActiveMeetingResource($meeting);
//            }
//        });
//
//        return Response::success(
//            'Meetings retrieved successfully!',
//            $formattedMeetings
//        );
//    }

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
    //for backend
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
        if ($meeting->status === 'complete') {
            $meeting->status = 'active';
            Log::info("Re-activating completed meeting {$meetId} due to new heartbeat from user {$user->id}.");
        }

        // This ensures the user is linked to the meeting
        $meeting->users()->syncWithoutDetaching([$user->id]);

        // Update the last heartbeat timestamp
        $meeting->last_heartbeat_at = now();
        $meeting->save();

        Log::info("Heartbeat received for meeting {$meetId} from user {$user->id}.");
        return response()->json(['message' => 'Heartbeat received.'], 200);
    }

    public function getSummary(Meeting $meeting): JsonResponse
    {
        $summaries = $this->meetingService->getMeetingSummaries($meeting);

        if ($summaries->isEmpty()) {
            return Response::error('No summary found for this meeting.', 404);
        }
        return Response::success(
            'Summaries retrieved successfully!',
            SummaryResource::collection($summaries)
        );
    }

    public function getTranscript(Meeting $meeting): JsonResponse
    {
        $transcript = $this->meetingService->getFinalTranscript($meeting);

        if (!$transcript) {
            return Response::error('Final transcript not found for this meeting.', 404);
        }
        return Response::success(
            'Transcript retrieved successfully!',
            new TranscriptResource($transcript)
        );
    }
}
