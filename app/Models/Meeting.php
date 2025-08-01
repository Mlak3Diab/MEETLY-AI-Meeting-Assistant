<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Meeting extends Model
{
    use HasFactory;
    protected $fillable = [
        'title',
        'duration',
        'meeting_date',
        'number_of_speakers',
    ];

    /**
     * Get the speakers for the meeting.
     */
    public function speakers()
    {
        return $this->hasMany(Speaker::class);
    }

    /**
     * Get the QAs for the meeting.
     */
    public function qas()
    {
        return $this->hasMany(QA::class);
    }

    /**
     * Get the summaries for the meeting.
     */
    public function summaries()
    {
        return $this->hasMany(Summary::class);
    }

    /**
     * Get the transcripts for the meeting.
     */
    public function transcripts()
    {
        return $this->hasMany(Transcript::class);
    }

    /**
     * The users that belong to the meeting.
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_meeting');
    }
}
