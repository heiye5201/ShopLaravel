<?php

namespace Modules\News\Models;

use Illuminate\Database\Eloquent\Model;

class NewsArticle extends Model
{
    protected $fillable = ['title', 'section', 'intro', 'image', 'body'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }
}
