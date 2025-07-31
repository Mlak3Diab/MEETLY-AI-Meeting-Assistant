<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QA extends Model
{
    protected $fillable = [
        'meeting_id',
        'question',
        'answer',
    ];

    /**
     * Get the meeting that owns the QA.
     */
    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }
}
