<?php

namespace Modules\Admin\Models;

use Illuminate\Database\Eloquent\Model;

class ShopPage extends Model
{
    protected $fillable = ['kind', 'title', 'status', 'policy_type', 'content'];
}
