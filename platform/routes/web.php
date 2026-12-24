<?php

use App\Http\Controllers\CustomerAuthController;
use Modules\News\Http\Controllers\JournalController;
use App\Services\AppCatalog;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/index');

Route::controller(CustomerAuthController::class)->name('reader.')->group(function () {
    Route::get('/login', 'form')->name('login');
    Route::get('/register', 'form')->name('register');
    Route::post('/login', 'submit')->middleware('throttle:5,1,reader-login')->name('authenticate');
    Route::post('/register', 'submit')->middleware('throttle:5,1,reader-register')->name('store');
    Route::post('/logout', 'logout')->name('logout');
});

Route::get('/index', function (AppCatalog $catalog, Illuminate\Http\Request $request) {
    if ($catalog->isEnabled('news')) {
        return app(JournalController::class)($request, $catalog);
    }

    return view('index', [
        'apps' => $catalog->listing()->where('enabled', true),
        'sections' => collect(),
    ]);
})->name('index');

Route::get('/apps/{slug}/play', fn (AppCatalog $catalog, string $slug) =>
    response()->file($catalog->file($slug, 'index.html'), ['Cache-Control' => 'no-store'])
)->name('apps.launch');

Route::get('/apps/{slug}/{asset}', fn (AppCatalog $catalog, string $slug, string $asset) =>
    response()->file($catalog->file($slug, $asset), [
        'Content-Type' => 'application/javascript',
        'Cache-Control' => 'no-store',
    ])
)->where('asset', '[a-zA-Z0-9._-]+\.js');
