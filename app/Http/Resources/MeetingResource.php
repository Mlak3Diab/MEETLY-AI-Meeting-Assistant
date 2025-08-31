<?php

namespace App\Http\Resources;

use App\Http\Resources\SpeakerResource;
use App\Http\Resources\TranscriptResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MeetingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'meet_id' => $this->meet_id,
            'title' => $this->title,
            'duration' => $this->duration,
            'date' => $this->meeting_date,
            'status' => $this->status,
            'number_of_speakers' => $this->number_of_speakers,
            'speakers' => SpeakerResource::collection($this->whenLoaded('speakers')),
            'transcripts' => new TranscriptResource($this->whenLoaded('transcripts')),
        ];
    }
}
