<?php

namespace Modules\News\Models;

use Illuminate\Database\Eloquent\Model;

class HomeSetting extends Model
{
    protected $table = 'news_home_settings';

    protected $fillable = ['id', 'settings'];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    public const DEFAULTS = [
        'blocks' => ['lead', 'apps', 'features'],
        'lead_id' => null,
        'pick_ids' => [],
        'show_picks' => true,
        'lead_title' => '封面故事',
        'picks_title' => '编辑精选',
        'features_title' => '图文专栏',
        'limit' => 9,
        'sections' => [],
    ];

    public static function read(): array
    {
        return array_replace(self::DEFAULTS, self::find(1)?->settings ?? []);
    }
}
