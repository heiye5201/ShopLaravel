<?php

namespace Modules\Admin\Models;

use Illuminate\Database\Eloquent\Model;

class MediaFile extends Model
{
    protected $fillable = ['content_hash', 'name', 'path', 'type', 'mime_type', 'size', 'group_id', 'uploaded_by', 'created_at'];

    protected $hidden = ['content_hash'];

    protected $appends = ['url'];

    public function getUrlAttribute(): string
    {
        return '/storage/'.$this->path;
    }
}
