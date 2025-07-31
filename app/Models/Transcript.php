<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transcript extends Model
{
    protected $fillable = [
        'meeting_id',
        'speaker_id',
        'content',
    ];

    /**
     * Get the meeting that owns the transcript.
     */
    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }

    /**
     * Get the speaker that owns the transcript.
     */
    public function speaker()
    {
        return $this->belongsTo(Speaker::class);
    }
}
