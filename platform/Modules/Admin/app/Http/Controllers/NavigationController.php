<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\AppCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Admin\Models\ShopMenu;

class NavigationController extends Controller
{
    public function index(): JsonResponse
    {
        return $this->response(ShopMenu::query()->where('placement', 'sidebar')->first()?->items ?? config('admin.navigation'));
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'groups' => ['required', 'array', 'list', 'size:3'],
            'groups.*' => ['required', 'array:id,label,items'],
            'groups.*.id' => ['required', 'string', 'distinct'],
            'groups.*.label' => ['required', 'string', 'max:100', 'regex:/\S/u'],
            'groups.*.items' => ['required', 'array', 'list', 'max:20'],
            'groups.*.items.*' => ['required', 'array:path,title,icon,enabled,children'],
            'groups.*.items.*.path' => ['required', 'string'],
            'groups.*.items.*.title' => ['required', 'string', 'max:100', 'regex:/\S/u'],
            'groups.*.items.*.enabled' => ['required', 'boolean'],
            'groups.*.items.*.icon' => ['sometimes', 'string'],
            'groups.*.items.*.children' => ['sometimes', 'array', 'list', 'max:20'],
            'groups.*.items.*.children.*' => ['required', 'array:path,title,enabled'],
            'groups.*.items.*.children.*.path' => ['required', 'string'],
            'groups.*.items.*.children.*.title' => ['required', 'string', 'max:100', 'regex:/\S/u'],
            'groups.*.items.*.children.*.enabled' => ['required', 'boolean'],
        ]);
        $defaults = collect(config('admin.navigation'))->keyBy('id');
        $groups = [];
        foreach ($data['groups'] as $group) {
            $default = $defaults->get($group['id']);
            if (! $default) {
                $this->invalid();
            }
            $groups[] = ['id' => $group['id'], 'label' => trim($group['label']), 'items' => $this->normalize($group['items'], $default['items'])];
        }
        ShopMenu::query()->updateOrCreate(['placement' => 'sidebar'], ['name' => '后台导航', 'items' => $groups]);

        return $this->response($groups);
    }

    private function normalize(array $items, array $defaults): array
    {
        $paths = array_column($items, 'path');
        $expected = array_column($defaults, 'path');
        sort($paths);
        sort($expected);
        if ($paths !== $expected) {
            $this->invalid();
        }
        $known = collect($defaults)->keyBy('path');
        $result = [];
        foreach ($items as $item) {
            $default = $known->get($item['path']);
            if (in_array($item['path'], ['/shop', '/shop/menus'], true) && ! $item['enabled']) {
                throw ValidationException::withMessages(['groups' => '请保留店铺管理及菜单栏入口，以便继续管理导航。']);
            }
            $row = ['path' => $item['path'], 'title' => trim($item['title']), 'enabled' => (bool) $item['enabled']];
            if (isset($default['icon'])) {
                $row['icon'] = $default['icon'];
            }
            if (isset($default['children'])) {
                $row['children'] = $this->normalize($item['children'] ?? [], $default['children']);
            } elseif (isset($item['children'])) {
                $this->invalid();
            }
            $result[] = $row;
        }

        return $result;
    }

    private function invalid(): never
    {
        throw ValidationException::withMessages(['groups' => '栏目结构无效，请重新加载；请使用显示开关管理现有栏目。']);
    }

    private function response(array $groups): JsonResponse
    {
        $defaults = config('admin.navigation');
        $operations = collect($defaults)->firstWhere('id', 'operations');
        $apps = collect($operations['items'])->firstWhere('path', '/apps');
        $shop = collect($operations['items'])->firstWhere('path', '/shop');
        $design = collect($shop['children'])->firstWhere('path', '/shop/design');

        foreach ($groups as &$group) {
            if ($group['id'] === 'operations') {
                $group['items'] = array_values(array_filter(
                    $group['items'],
                    fn (array $item) => ! in_array($item['path'], ['/advanced-styles', '/marketing'], true),
                ));
                if (! in_array($apps['path'], array_column($group['items'], 'path'), true)) {
                    $group['items'][] = $apps;
                }
            }
            foreach ($group['items'] as &$item) {
                if ($item['path'] === '/settings' && $item['title'] === '账号设置') {
                    $item['title'] = '设置';
                }
                if ($item['path'] === '/shop') {
                    $paths = array_column($item['children'], 'path');
                    if (! in_array($design['path'], $paths, true)) {
                        $position = array_search('/shop/pages', $paths, true);
                        array_splice($item['children'], $position === false ? 0 : $position, 0, [$design]);
                    }
                }
            }
            unset($item);
        }
        unset($group);

        $shortcuts = app(AppCatalog::class)->listing()->where('enabled', true)->where('in_navigation', true)->values();

        return response()->json(['data' => $groups, 'defaults' => $defaults, 'shortcuts' => $shortcuts])->header('Cache-Control', 'no-store');
    }
}
