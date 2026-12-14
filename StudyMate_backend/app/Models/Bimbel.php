<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bimbel extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'name_normalized',
        'phone',
        'phone_normalized',
        'category',
        'description',
        'logo_path',
        'poster_path',
        'province',
        'city',
        'address',
        'email',
        'website_url',
        'google_maps_url',
        'minimum_price',
        'maximum_price',
        'status',
        'display_order',
    ];

    protected $casts = [
        'minimum_price' => 'integer',
        'maximum_price' => 'integer',
        'display_order' => 'integer',
    ];

    public function educationLevels(): HasMany
    {
        return $this->hasMany(BimbelEducationLevel::class);
    }
}
