<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CaptionFile extends Model
{
    protected $fillable = ['user_id', 'meeting_id', 'raw_captions'];
    protected $casts = ['raw_captions' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
