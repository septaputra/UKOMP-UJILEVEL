<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BimbelEducationLevel extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'bimbel_id',
        'education_level',
    ];

    public function bimbel(): BelongsTo
    {
        return $this->belongsTo(Bimbel::class);
    }
}
