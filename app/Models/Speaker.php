<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Speaker extends Model
{
    use HasFactory;
    protected $fillable = [
        'meeting_id',
        'name',
    ];

    /**
     * Get the meeting that owns the speaker.
     */
    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }

    /**
     * Get the transcripts for the speaker.
     */
    public function transcripts()
    {
        return $this->hasMany(Transcript::class);
    }
}
