<?php

use Illuminate\Support\Facades\Route;
use Modules\News\Http\Controllers\HomeSettingsController;
use Modules\News\Http\Controllers\JournalController;
use Modules\News\Http\Controllers\NewsController;
use Modules\News\Http\Middleware\RequireNews;

Route::middleware(['web', RequireNews::class])->group(function () {
    Route::get('/news', JournalController::class)->name('news.index');
    Route::get('/news/{article}', JournalController::class)->where('article', '[1-9][0-9]*')->name('news.show');

    Route::middleware('auth')->prefix('api/v1/admin/apps/news/home')->group(function () {
        Route::get('/', [HomeSettingsController::class, 'show']);
        Route::put('/', [HomeSettingsController::class, 'update']);
    });

    Route::middleware('auth')->prefix('api/v1/admin/apps/news/articles')->name('admin.news.')->group(function () {
        Route::get('/', [NewsController::class, 'index'])->name('index');
        Route::get('/{article}', [NewsController::class, 'show'])->name('show');
        Route::post('/', [NewsController::class, 'save'])->name('store');
        Route::patch('/{article}', [NewsController::class, 'save'])->name('update');
    });
});
