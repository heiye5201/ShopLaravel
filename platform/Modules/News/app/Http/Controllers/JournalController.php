<?php

namespace Modules\News\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\AppCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\News\Models\HomeSetting;
use Modules\News\Models\NewsArticle;

class JournalController extends Controller
{
    private const COLUMNS = ['id', 'title', 'section', 'intro', 'image'];

    public function __invoke(Request $request, AppCatalog $catalog, ?int $article = null): View
    {
        $published = NewsArticle::query()->whereNotNull('published_at');
        $sections = (clone $published)->distinct()->orderBy('section')->pluck('section');
        $settings = HomeSetting::read();
        $apps = $catalog->listing()->where('enabled', true);
        $showApps = in_array('apps', $settings['blocks'], true);
        $section = is_string($request->query('section')) ? $request->query('section') : '';
        $home = $request->routeIs('index') && $section === '';
        if ($home && $settings['sections']) {
            $sections = collect($settings['sections'])->intersect($sections);
        }

        $current = $article ? (clone $published)->findOrFail($article) : null;
        $data = compact('apps', 'sections', 'section', 'current', 'showApps', 'home');
        if ($current) {
            return view('index', $data);
        }

        $published->latest('published_at')->latest('id');
        if (! $home) {
            if ($section !== '') {
                $published->where('section', $section);
            }
            $stories = $published->paginate(10, self::COLUMNS)->withQueryString();

            return view('index', $data + compact('stories'));
        }

        $latest = (clone $published)->limit(max(4, $settings['limit'] + 1))->get(self::COLUMNS);
        $selected = (clone $published)->whereIn('id', array_filter([
            $settings['lead_id'], ...$settings['pick_ids'],
        ]))->get(self::COLUMNS)->keyBy('id');
        $lead = null;
        $picks = collect();
        if (in_array('lead', $settings['blocks'], true)) {
            $lead = $selected->get($settings['lead_id']) ?? $latest->first();
            $latest = $latest->reject(fn ($story) => $story->is($lead));
            if ($settings['show_picks']) {
                $picks = collect($settings['pick_ids'])->map(fn ($id) => $selected->get($id))
                    ->filter(fn ($story) => $story && ! $story->is($lead))
                    ->concat($latest)->unique('id')->take(3);
            }
        }
        $features = $latest->take($settings['limit']);

        return view('index', $data + compact('settings', 'lead', 'picks', 'features'));
    }
}
