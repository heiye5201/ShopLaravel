<?php

namespace Modules\News\Providers;

use Illuminate\Support\ServiceProvider;

class NewsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $root = dirname(__DIR__, 2);
        $this->loadMigrationsFrom($root.'/database/migrations');
        $this->loadViewsFrom($root.'/resources/views', 'news');
        $this->loadRoutesFrom($root.'/routes/web.php');
    }
}
