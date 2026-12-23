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
        $installed = DB::table('installed_apps')->pluck('slug');

        return $this->modules()->map(function ($module, $slug) use ($installed) {
            $meta = $module->get('marketplace');

            return [
                'slug' => $slug,
                'title' => $meta['title'],
                'category' => $meta['category'],
                'description' => $module->get('description'),
                'installed' => $installed->containsStrict($slug),
                'url' => route('apps.launch', ['slug' => $slug], false),
            ];
        })->values();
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
        abort_unless($module && DB::table('installed_apps')->where('slug', $slug)->exists(), 404);
        abort_unless($file === 'index.html' || in_array($file, $module->get('marketplace')['assets'], true), 404);

        return $module->getPath().'/resources/web/'.$file;
    }
}
