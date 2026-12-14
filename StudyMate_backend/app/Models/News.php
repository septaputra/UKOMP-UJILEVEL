<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class News extends Model
{
    protected $table = 'news';

    public $timestamps = false;

    protected $fillable = [
        'title',
        'article_title',
        'summary',
        'category',
        'thumbnail_url',
        'source_name',
        'source_url',
        'source_url_hash',
        'status',
    ];
}
