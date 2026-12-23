<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\ProductContentSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Admin\Models\ShopPage;

class ShopPageController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => ShopPage::query()->latest('updated_at')->orderByDesc('id')->get()])
            ->header('Cache-Control', 'no-store');
    }

    public function store(Request $request): JsonResponse
    {
        return $this->save($request);
    }

    public function update(Request $request, ShopPage $page): JsonResponse
    {
        return $this->save($request, $page);
    }

    private function save(Request $request, ?ShopPage $page = null): JsonResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in($page ? [$page->kind] : ['custom', 'policy'])],
            'title' => ['required', 'string', 'max:255', 'regex:/\S/u'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'policy_type' => ['required_if:kind,policy', 'nullable', Rule::in(['privacy', 'terms', 'refund', 'shipping', 'other'])],
            'content' => ['required', 'string', 'max:50000', 'regex:/\S/u'],
        ]);
        $data['title'] = trim($data['title']);
        $data['content'] = app(ProductContentSanitizer::class)->sanitize($data['content']);
        if ($data['content'] === null) {
            throw ValidationException::withMessages(['content' => '请填写页面内容。']);
        }
        $data['policy_type'] = $data['kind'] === 'policy' ? $data['policy_type'] : null;
        $creating = $page === null;
        $page ??= new ShopPage;
        $page->fill($data)->save();

        return response()->json(['data' => $page->fresh()], $creating ? 201 : 200);
    }
}
