<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Summary extends Model
{
    protected $fillable = [
        'meeting_id',
        'summary_text',
    ];

    /**
     * Get the meeting that owns the summary.
     */
    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }
}
