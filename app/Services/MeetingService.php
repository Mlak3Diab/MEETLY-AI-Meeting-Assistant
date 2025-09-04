<?php

namespace App\Services;

use App\Models\Meeting;
use App\Models\Transcript;
use App\Models\User;
use App\Http\Resources\MeetingResource;
use Illuminate\Database\Eloquent\Collection;


class MeetingService
{
    /**
     * Get all meetings for a given user.
     *
     * @param  User  $user
     * @return \Illuminate\Http\Resources\Json\ResourceCollection
     */
//    public function getUserMeetings(User $user): Collection
//    {
//        return $user->meetings()->with(['speakers', 'transcripts'])->get();
//    }

    public function getUserMeetings(User $user, ?string $searchTerm = null): Collection
    {
        $query = $user->meetings()->with(['speakers', 'transcripts']);

        if ($searchTerm) {
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', "%{$searchTerm}%")
                    ->orWhereHas('speakers', function ($subQuery) use ($searchTerm) {
                        $subQuery->where('name', 'like', "%{$searchTerm}%");
                    })
                    ->orWhere('meeting_date', 'like', "%{$searchTerm}%");
            });
        }
        return $query->get();
    }
    public function updateMeetingTitle(Meeting $meeting, string $newTitle): Meeting
    {
        $meeting->update(['title' => $newTitle]);
        return $meeting;
    }

    public function deleteMeeting(Meeting $meeting): ?bool
    {
        return $meeting->delete();
    }
    public function getMeetingDetails(Meeting $meeting): Meeting
    {
        return $meeting->load(['speakers', 'transcripts']);
    }

    public function getMeetingSummaries(Meeting $meeting): Collection
    {
        return $meeting->summaries;
    }
    public function getFinalTranscript(Meeting $meeting): ?Transcript
    {
        return $meeting->transcripts;
    }
}
