<?php

namespace Modules\Admin\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Admin\Models\MediaFile;
use Throwable;

class MediaLibrary
{
    private const EXTENSIONS = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif',
        'video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov',
    ];

    public function store(File|UploadedFile $file, string $name, int $userId, ?int $groupId = null, ?string $expectedType = null): MediaFile
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getPathname());
        $image = str_starts_with((string) $mime, 'image/');
        if (! isset(self::EXTENSIONS[$mime]) || ($image && ! @getimagesize($file->getPathname()))) {
            throw ValidationException::withMessages(['file' => '请选择 JPG、PNG、WebP、GIF 图片或 MP4、WebM、MOV 视频。']);
        }

        $type = $image ? 'image' : 'video';
        if ($expectedType && $expectedType !== $type) {
            throw ValidationException::withMessages(['file' => '文件内容与所选类型不符。']);
        }
        if (($image && $file->getSize() >= 8388608) || $file->getSize() > 104857600) {
            throw ValidationException::withMessages(['file' => '图片须小于 8 MB，视频不能超过 100 MB。']);
        }
        $hash = hash_file('sha256', $file->getPathname());
        $existing = MediaFile::where('content_hash', $hash)->first();
        if ($existing) {
            return $existing;
        }

        $disk = Storage::disk('public');
        $path = $disk->putFileAs($image ? 'products' : 'videos', $file, Str::random(40).'.'.self::EXTENSIONS[$mime]);
        abort_if($path === false, 500, '文件保存失败。');
        try {
            return MediaFile::create([
                'content_hash' => $hash,
                'name' => mb_substr(basename($name), 0, 255),
                'path' => $path,
                'type' => $image ? 'image' : 'video',
                'mime_type' => $mime,
                'size' => $file->getSize(),
                'group_id' => $groupId,
                'uploaded_by' => $userId,
            ]);
        } catch (Throwable $error) {
            $disk->delete($path);
            if ($error instanceof UniqueConstraintViolationException) {
                return MediaFile::where('content_hash', $hash)->firstOrFail();
            }
            throw $error;
        }
    }

    public function importExisting(): int
    {
        $disk = Storage::disk('public');
        $count = 0;
        foreach (['products', 'videos'] as $folder) {
            foreach ($disk->allFiles($folder) as $path) {
                if (MediaFile::where('path', $path)->exists()) {
                    continue;
                }
                $mime = $disk->mimeType($path);
                if (! isset(self::EXTENSIONS[$mime])) {
                    continue;
                }
                $hash = hash_file('sha256', $disk->path($path));
                $file = MediaFile::firstOrCreate(['path' => $path], [
                    'content_hash' => MediaFile::where('content_hash', $hash)->exists() ? null : $hash,
                    'name' => basename($path),
                    'type' => str_starts_with($mime, 'image/') ? 'image' : 'video',
                    'mime_type' => $mime,
                    'size' => $disk->size($path),
                    'created_at' => CarbonImmutable::createFromTimestampUTC($disk->lastModified($path)),
                ]);
                $count += (int) $file->wasRecentlyCreated;
            }
        }

        return $count;
    }
}
