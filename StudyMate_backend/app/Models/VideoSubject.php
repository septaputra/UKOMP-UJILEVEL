<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoSubject extends Model
{
    public $timestamps = false;

    protected $table = 'video_subjects';

    protected $fillable = ['video_id', 'subject', 'subject_normalized'];

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }
}
