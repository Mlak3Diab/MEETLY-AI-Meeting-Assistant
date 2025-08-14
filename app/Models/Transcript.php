<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transcript extends Model
{
    use HasFactory;
    protected $fillable = ['meeting_id', 'content'];

    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }

}
