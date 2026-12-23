<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShopSeoController extends Controller
{
    public function show(): JsonResponse
    {
        $settings = DB::table('shop_seo_settings')->where('id', 1)->first(['title', 'description', 'keywords']);

        return response()->json(['data' => $settings ?? ['title' => '', 'description' => '', 'keywords' => '']])
            ->header('Cache-Control', 'no-store');
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['present', 'nullable', 'string', 'max:75'],
            'description' => ['present', 'nullable', 'string', 'max:320'],
            'keywords' => ['present', 'nullable', 'string', 'max:1000'],
        ]);
        $data = array_map(fn (?string $value): string => $value ?? '', $data);
        $keywords = array_values(array_unique(array_filter(
            array_map('trim', preg_split('/[,，\r\n]/u', $data['keywords'])),
            fn (string $value): bool => $value !== '',
        )));
        if (count($keywords) > 10) {
            throw ValidationException::withMessages(['keywords' => '搜索引擎关键词最多添加10个。']);
        }
        $data['keywords'] = implode(',', $keywords);
        DB::table('shop_seo_settings')->upsert([['id' => 1, ...$data]], ['id'], ['title', 'description', 'keywords']);

        return response()->json(['data' => $data])->header('Cache-Control', 'no-store');
    }
}
