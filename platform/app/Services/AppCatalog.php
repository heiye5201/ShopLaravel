<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Nwidart\Modules\Facades\Module;

class AppCatalog
{
    private function modules(): Collection
    {
        return collect(Module::allEnabled())
            ->filter(fn ($module) => $module->get('marketplace'))
            ->keyBy(fn ($module) => $module->get('alias'));
    }

    public function listing(): Collection
    {
        $installed = DB::table('installed_apps')->get()->keyBy('slug');

        return $this->modules()->map(function ($module, $slug) use ($installed) {
            $meta = $module->get('marketplace');

            $state = $installed->get($slug);

            return [
                'slug' => $slug,
                'title' => $meta['title'],
                'category' => $meta['category'],
                'description' => $module->get('description'),
                'logo' => $meta['logo'] ?? '/images/apps/default.svg',
                'hot_rank' => $meta['hot_rank'] ?? null,
                'private' => $meta['private'] ?? false,
                'installed' => $state !== null,
                'enabled' => (bool) ($state->enabled ?? false),
                'pinned' => (bool) ($state->pinned ?? false),
                'in_navigation' => (bool) ($state->in_navigation ?? false),
                'url' => $meta['url'] ?? route('apps.launch', ['slug' => $slug], false),
                'manage' => $meta['manage'] ?? null,
            ];
        })->sortByDesc('pinned')->values();
    }

    public function isEnabled(string $slug): bool
    {
        return $this->modules()->has($slug) && DB::table('installed_apps')->where('slug', $slug)->where('enabled', true)->exists();
    }

    public function updatePreferences(string $slug, array $preferences): void
    {
        abort_unless($this->modules()->has($slug), 404);
        $row = DB::table('installed_apps')->where('slug', $slug);
        abort_unless($row->exists(), 404);
        $row->update($preferences);
    }

    public function setInstalled(string $slug, bool $installed): void
    {
        abort_unless($this->modules()->has($slug), 404);
        $apps = DB::table('installed_apps');
        if ($installed) {
            $apps->insertOrIgnore(['slug' => $slug]);
        } else {
            $apps->where('slug', $slug)->delete();
        }
    }

    public function file(string $slug, string $file): string
    {
        $module = $this->modules()->get($slug);
        abort_unless($module && DB::table('installed_apps')->where('slug', $slug)->where('enabled', true)->exists(), 404);
        abort_unless(isset($module->get('marketplace')['assets']), 404);
        abort_unless($file === 'index.html' || in_array($file, $module->get('marketplace')['assets'], true), 404);

        return $module->getPath().'/resources/web/'.$file;
    }
}
