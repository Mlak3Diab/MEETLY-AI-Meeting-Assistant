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
            'title' => $this->title,
            'duration' => $this->duration,
            'date' => $this->meeting_date,
            'speakers' => SpeakerResource::collection($this->whenLoaded('speakers')),
            'transcripts' => TranscriptResource::collection($this->whenLoaded('transcripts')),
        ];
    }
}
