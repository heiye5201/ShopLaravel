<?php

namespace Modules\News\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\News\Models\HomeSetting;
use Modules\News\Models\NewsArticle;

class HomeSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        $articles = NewsArticle::whereNotNull('published_at')->latest('published_at')->latest('id')
            ->get(['id', 'title', 'section']);
        $ids = $articles->pluck('id');
        $data = HomeSetting::read();
        if (! $ids->contains($data['lead_id'])) {
            $data['lead_id'] = null;
        }
        $data['pick_ids'] = collect($data['pick_ids'])->intersect($ids)->values();
        $data['sections'] = collect($data['sections'])->intersect($articles->pluck('section'))->values();

        return response()->json(['data' => $data, 'articles' => $articles, 'defaults' => HomeSetting::DEFAULTS]);
    }

    public function update(Request $request): JsonResponse
    {
        $published = Rule::exists('news_articles', 'id')->whereNotNull('published_at');
        $data = $request->validate([
            'blocks' => ['required', 'array', 'list', 'min:1', 'max:3'],
            'blocks.*' => ['distinct', Rule::in(HomeSetting::DEFAULTS['blocks'])],
            'lead_id' => ['present', 'nullable', 'integer', $published],
            'pick_ids' => ['present', 'array', 'list', 'max:3'],
            'pick_ids.*' => ['integer', 'distinct', $published],
            'show_picks' => ['required', 'boolean'],
            'lead_title' => ['required', 'string', 'max:16'],
            'picks_title' => ['required', 'string', 'max:16'],
            'features_title' => ['required', 'string', 'max:16'],
            'limit' => ['required', 'integer', 'min:1', 'max:24'],
            'sections' => ['present', 'array', 'list', 'max:12'],
            'sections.*' => ['string', 'distinct', Rule::exists('news_articles', 'section')->whereNotNull('published_at')],
        ], [
            'blocks.required' => '至少保留一个首页板块。',
            '*.exists' => '所选内容已下线，请刷新后重新选择。',
            'pick_ids.*.distinct' => '精选文章不能重复。',
        ]);
        if (in_array($data['lead_id'], $data['pick_ids'])) {
            throw ValidationException::withMessages(['lead_id' => '头条和精选不能选择同一篇新闻。']);
        }

        HomeSetting::updateOrCreate(['id' => 1], ['settings' => $data]);

        return $this->show();
    }
}
