<?php

namespace Modules\News\Http\Middleware;

use App\Services\AppCatalog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireNews
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(app(AppCatalog::class)->isEnabled('news'), 404);

        return $next($request);
    }
}
