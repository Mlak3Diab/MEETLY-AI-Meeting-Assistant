<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    // Make sure 'raw_ai_data' is fillable if you plan to save the whole JSON
    protected $fillable = [
        'meeting_id',
        'task_description',
        'assigned_to',
        'deadline',
        'is_completed',
        'raw_ai_data' // Ensure this is fillable
    ];

    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }
    public function user()
    {

        return $this->belongsTo(User::class, 'assigned_to');
    }
}
