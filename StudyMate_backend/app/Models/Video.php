<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Video extends Model
{
    protected $table = 'videos';

    protected $fillable = [
        'title',
        'youtube_title',
        'youtube_url',
        'youtube_video_id',
        'education_level',
        'thumbnail_url',
        'status',
        'availability_status',
    ];

    public function subject(): HasOne
    {
        return $this->hasOne(VideoSubject::class);
    }
}
