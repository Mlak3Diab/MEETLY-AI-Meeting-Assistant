<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CaptionFile extends Model
{
    protected $fillable = [
        'user_id',
        'file',
    ];

    /**
     * Get the user that owns the caption file.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
