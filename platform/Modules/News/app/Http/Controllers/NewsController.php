<?php

namespace Modules\News\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\News\Models\NewsArticle;
use App\Services\ProductContentSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class NewsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $input = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'page' => ['integer', 'min:1'],
        ]);
        $query = NewsArticle::query()->select(['id', 'title', 'image', 'section', 'published_at', 'updated_at']);
        if (isset($input['search'])) {
            $query->where('title', 'like', '%'.$input['search'].'%');
        }

        return response()->json($query->latest('updated_at')->latest('id')->paginate(15));
    }

    public function show(NewsArticle $article): JsonResponse
    {
        return response()->json(['data' => $article]);
    }

    public function save(Request $request, ProductContentSanitizer $sanitizer, ?NewsArticle $article = null): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'section' => ['required', 'string', 'max:20'],
            'intro' => ['required', 'string', 'max:240'],
            'image' => ['required', 'string', 'max:255', 'regex:~^/(images/journal/(rail|city|moon|books)\.svg|storage/products/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp|gif))$~i'],
            'body' => ['required', 'string', 'max:50000'],
            'published' => ['required', 'boolean'],
        ]);
        $data['body'] = $sanitizer->sanitize($data['body']);
        if ($data['body'] === null) {
            throw ValidationException::withMessages(['body' => '请填写新闻正文。']);
        }

        $article ??= new NewsArticle;
        $article->published_at = $data['published'] ? ($article->published_at ?? now()) : null;
        unset($data['published']);
        $article->fill($data)->save();

        return response()->json(['data' => $article], $article->wasRecentlyCreated ? 201 : 200);
    }
}
