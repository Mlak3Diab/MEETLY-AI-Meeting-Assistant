<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class TranscriptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'content_excerpt' => Str::limit($this->content, 150),
        ];
    }
}
