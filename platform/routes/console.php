<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('media:import', function (\Modules\Admin\Services\MediaLibrary $library) {
    $this->info('已补录 '.$library->importExisting().' 个文件。');
})->purpose('补录已上传的图片和视频');

\Illuminate\Support\Facades\Schedule::call(function () {
    $disk = \Illuminate\Support\Facades\Storage::disk('local');
    foreach ($disk->allFiles('media-parts') as $path) {
        if ($disk->lastModified($path) < now()->subDay()->timestamp) {
            $disk->delete($path);
        }
    }
})->daily();
