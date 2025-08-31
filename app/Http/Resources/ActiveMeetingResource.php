<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActiveMeetingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'meet_id' => $this->meet_id,
            'title' => $this->title,
            'status' => $this->status,
            'transcripts' => new TranscriptResource($this->whenLoaded('transcripts')),
            'message' => 'Meeting is in progress, you can join with the url.',
            'url' => 'https://meet.google.com/' . $this->meet_id,
        ];
    }
}
