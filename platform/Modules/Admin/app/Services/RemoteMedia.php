<?php

namespace Modules\Admin\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Modules\Admin\Models\MediaFile;

class RemoteMedia
{
    public function import(string $url, string $type, int $userId, ?int $groupId): MediaFile
    {
        $parts = parse_url($url);
        $host = $parts['host'] ?? '';
        $scheme = $parts['scheme'] ?? '';
        $port = $scheme === 'https' ? 443 : 80;
        if (! in_array($scheme, ['http', 'https'], true) || isset($parts['user']) || isset($parts['pass'])
            || ($parts['port'] ?? $port) !== $port || ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || preg_match('/[\\\\\s]/', $url)) {
            throw ValidationException::withMessages(['url' => '请填写公开的 HTTP 或 HTTPS 文件直链。']);
        }

        // Use the validated address for the connection too. Never follow a redirect to another host.
        $ip = gethostbyname($host);
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)) {
            throw ValidationException::withMessages(['url' => '地址无法解析或不是公网地址。']);
        }

        $limit = $type === 'image' ? 8388607 : 104857600;
        $temp = tmpfile();
        $path = stream_get_meta_data($temp)['uri'];
        try {
            $response = Http::withoutRedirecting()->connectTimeout(5)->timeout(60)
                ->withOptions([
                    'proxy' => '', 'decode_content' => false,
                    'curl' => [CURLOPT_RESOLVE => ["$host:$port:$ip"], CURLOPT_MAXFILESIZE_LARGE => $limit],
                    'progress' => static function ($total, $received) use ($limit) {
                        if (max($total, $received) > $limit) {
                            throw ValidationException::withMessages(['url' => '文件超过大小限制。']);
                        }
                    },
                ])->sink($path)->get($url);
            if (! $response->ok()) {
                throw ValidationException::withMessages(['url' => '请使用无需登录、无需跳转的图片或视频直链。']);
            }
            $name = basename(rawurldecode($parts['path'] ?? '')) ?: 'download';

            return app(MediaLibrary::class)->store(new File($path), $name, $userId, $groupId, $type);
        } catch (ConnectionException|\GuzzleHttp\Exception\TransferException $e) {
            throw ValidationException::withMessages(['url' => '下载失败，请检查文件链接、大小和网络。']);
        } finally {
            fclose($temp);
        }
    }
}
