<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\File;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Admin\Models\MediaFile;
use Modules\Admin\Services\MediaLibrary;
use Modules\Admin\Services\RemoteMedia;

class MediaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $params = $request->validate([
            'search' => 'nullable|string|max:255',
            'type' => 'nullable|in:image,video',
            'size' => 'nullable|in:small,medium,large',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
            'group' => 'nullable|integer|min:0',
            'sort' => 'nullable|in:newest,oldest,largest,smallest,name',
            'page' => 'integer|min:1',
        ]);
        $files = MediaFile::query();
        if (isset($params['search'])) {
            $pattern = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $params['search']);
            $files->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$pattern.'%']);
        }
        if (isset($params['group'])) {
            $files->where('group_id', (int) $params['group'] ?: null);
        }
        if (isset($params['type'])) {
            $files->where('type', $params['type']);
        }
        foreach (['from', 'to'] as $key) {
            if (isset($params[$key])) {
                $day = CarbonImmutable::parse($params[$key], 'Asia/Shanghai');
                $files->where('created_at', $key === 'from' ? '>=' : '<', ($key === 'from' ? $day : $day->addDay())->utc());
            }
        }
        match ($params['size'] ?? '') {
            'small' => $files->where('size', '<', 1048576),
            'medium' => $files->whereBetween('size', [1048576, 10485759]),
            'large' => $files->where('size', '>=', 10485760),
            default => null,
        };
        [$column, $direction] = match ($params['sort'] ?? '') {
            'oldest' => ['created_at', 'asc'],
            'largest' => ['size', 'desc'],
            'smallest' => ['size', 'asc'],
            'name' => ['name', 'asc'],
            default => ['created_at', 'desc'],
        };
        $page = $files->orderBy($column, $direction)->latest('id')->paginate(20);
        $counts = MediaFile::selectRaw('group_id, count(*) as total, sum(size) as bytes')->groupBy('group_id')->get();
        $groups = DB::table('media_groups')->orderBy('name')->get(['id', 'name']);
        $byGroup = $counts->pluck('total', 'group_id');
        foreach ($groups as $group) {
            $group->count = $byGroup[$group->id] ?? 0;
        }

        return response()->json([
            'data' => $page->items(),
            'meta' => ['page' => $page->currentPage(), 'last' => $page->lastPage(), 'total' => $page->total()],
            'groups' => $groups,
            'summary' => [
                'count' => $counts->sum('total'), 'ungrouped' => $byGroup[''] ?? 0,
                'used' => $counts->sum('bytes'), 'free' => disk_free_space(Storage::disk('public')->path('')) ?: 0,
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function createGroup(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => 'required|string|max:60|unique:media_groups,name'], [
            'name.unique' => '该分组已存在。', 'name.required' => '请输入分组名称。',
        ]);
        $id = DB::table('media_groups')->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);

        return response()->json(['data' => ['id' => $id] + $data], 201);
    }

    public function move(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:20',
            'ids.*' => 'integer|distinct|exists:media_files,id',
            'group_id' => 'present|nullable|integer|exists:media_groups,id',
        ]);
        MediaFile::whereKey($data['ids'])->update(['group_id' => $data['group_id']]);

        return response()->json(['message' => '分组已更新。']);
    }

    private function uploaded(MediaFile $record): JsonResponse
    {
        return response()->json([
            'data' => $record,
            'duplicate' => ! $record->wasRecentlyCreated,
        ], $record->wasRecentlyCreated ? 201 : 200);
    }

    public function importUrl(Request $request, RemoteMedia $remote): JsonResponse
    {
        $data = $request->validate([
            'url' => 'required|string|max:2048|url:http,https',
            'type' => 'required|in:image,video',
            'group_id' => 'nullable|integer|exists:media_groups,id',
        ]);

        return $this->uploaded($remote->import($data['url'], $data['type'], $request->user()->id, $data['group_id'] ?? null));
    }

    public function upload(Request $request, MediaLibrary $library): JsonResponse
    {
        $data = $request->validate([
            'type' => 'sometimes|in:image,video',
            'file' => 'required|file|max:2048',
            'group_id' => 'nullable|integer|exists:media_groups,id',
        ]);
        $file = $data['file'];
        $record = $library->store($file, $file->getClientOriginalName(), $request->user()->id, $data['group_id'] ?? null, $data['type'] ?? null);

        return $this->uploaded($record);
    }

    public function chunk(Request $request, MediaLibrary $library): JsonResponse
    {
        $data = $request->validate([
            'upload' => 'required|uuid', 'name' => 'required|string|max:255',
            'group_id' => 'nullable|integer|exists:media_groups,id',
            'offset' => 'required|integer|min:0|max:104857599',
            'total' => 'required|integer|min:1|max:104857600',
            'type' => 'sometimes|in:image,video',
            'chunk' => 'required|file|max:1024',
        ]);
        $user = $request->user()->id;
        $disk = Storage::disk('local');
        $path = 'media-parts/'.$user.'/'.$data['upload'].'.part';
        $disk->makeDirectory(dirname($path));
        $handle = @fopen($disk->path($path), $data['offset'] == 0 ? 'x+b' : 'r+b');
        abort_unless($handle, 409, '上传已过期，请重试。');
        try {
            abort_unless(flock($handle, LOCK_EX), 409);
            $offset = (int) $data['offset'];
            $length = $data['chunk']->getSize();
            abort_if(fstat($handle)['size'] !== $offset || $offset + $length > $data['total'], 409, '上传进度不符，请重试。');
            fseek($handle, $offset);
            abort_unless(fwrite($handle, $data['chunk']->get()) === $length, 500);
            fflush($handle);
            if ($offset + $length < $data['total']) {
                return response()->json(['received' => $offset + $length]);
            }

            try {
                $record = $library->store(new File($disk->path($path)), $data['name'], $user, $data['group_id'] ?? null, $data['type'] ?? null);

                return $this->uploaded($record);
            } finally {
                $disk->delete($path);
            }
        } finally {
            fclose($handle);
        }
    }
}
