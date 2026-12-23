<?php

use App\Services\AppCatalog;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/index');

Route::get('/index', fn (AppCatalog $catalog) => view('index', [
    'apps' => $catalog->listing()->where('installed', true),
]))->name('index');

Route::get('/apps/{slug}/play', fn (AppCatalog $catalog, string $slug) =>
    response()->file($catalog->file($slug, 'index.html'), ['Cache-Control' => 'no-store'])
)->name('apps.launch');

Route::get('/apps/{slug}/{asset}', fn (AppCatalog $catalog, string $slug, string $asset) =>
    response()->file($catalog->file($slug, $asset), [
        'Content-Type' => 'application/javascript',
        'Cache-Control' => 'no-store',
    ])
)->where('asset', '[a-zA-Z0-9._-]+\.js');
