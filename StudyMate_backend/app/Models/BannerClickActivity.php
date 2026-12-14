<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BannerClickActivity extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'banner_id',
        'user_id',
        'clicked_at',
    ];

    protected $casts = [
        'banner_id' => 'integer',
        'user_id' => 'integer',
        'clicked_at' => 'datetime',
    ];

    public function banner(): BelongsTo
    {
        return $this->belongsTo(Banner::class);
    }
}
