<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Summary extends Model
{
    use HasFactory;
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
