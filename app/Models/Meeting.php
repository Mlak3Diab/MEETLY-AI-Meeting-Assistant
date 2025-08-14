<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Meeting extends Model
{
    use HasFactory;
    protected $fillable = ['meet_id', 'title', 'duration', 'meeting_date', 'number_of_speakers'];

    public function speakers()
    {
        return $this->hasMany(Speaker::class);
    }


    public function qas()
    {
        return $this->hasMany(QA::class);
    }

    public function summaries()
    {
        return $this->hasMany(Summary::class);
    }
    public function transcript()
    {
        return $this->hasOne(Transcript::class);
    }
    public function captionFiles()
    {
        return $this->hasMany(CaptionFile::class, 'meeting_id', 'meet_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_meeting');
    }
}
