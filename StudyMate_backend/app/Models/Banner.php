<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Banner extends Model
{
    protected $fillable = [
        'title',
        'image_path',
        'position',
        'status',
        'display_order',
        'target_type',
        'target_id',
        'target_url',
    ];

    protected $casts = [
        'display_order' => 'integer',
        'target_id' => 'integer',
    ];

    public function clickActivities(): HasMany
    {
        return $this->hasMany(BannerClickActivity::class);
    }
}
