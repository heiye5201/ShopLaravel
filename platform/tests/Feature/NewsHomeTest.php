<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\News\Models\NewsArticle;
use Tests\TestCase;

class NewsHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_selection_and_fallback_are_separate_from_archive(): void
    {
        $api = '/api/v1/admin/apps/news/home';
        $install = '/api/v1/admin/apps/news';
        $this->actingAs(User::factory()->create());
        $this->getJson($api)->assertNotFound();
        $this->putJson($install, ['installed' => true])->assertOk();
        $result = $this->getJson($api)->assertOk()->json();
        [$first, $second, $third, $last] = $result['articles'];
        $settings = $result['data'];
        $settings['blocks'] = ['apps', 'lead', 'features'];
        $settings['lead_id'] = $last['id'];
        $settings['pick_ids'] = [$third['id'], $second['id']];
        $settings['sections'] = [$last['section'], $first['section']];
        $settings['limit'] = 1;
        $settings['lead_title'] = '本周封面';
        $this->putJson($api, ['blocks' => []] + $settings)->assertUnprocessable();
        $this->putJson($api, ['pick_ids' => [$last['id']]] + $settings)->assertUnprocessable();
        $this->putJson($api, $settings)->assertOk();
        $this->get('/index')->assertOk()->assertSeeTextInOrder([
            $last['section'], $first['section'], '已安装应用', '本周封面', $last['title'],
            '编辑精选', $third['title'], $second['title'], '图文专栏', $first['title'],
        ]);
        $this->get('/news')->assertOk()->assertSeeTextInOrder([$first['title'], $second['title'], $last['title']]);
        NewsArticle::whereKey($last['id'])->update(['published_at' => null]);
        $this->get('/index')->assertOk()->assertDontSeeText($last['title'])->assertSeeTextInOrder(['本周封面', $first['title']]);
        $this->putJson($api, $settings)->assertUnprocessable();
        $settings['lead_id'] = null;
        $settings['sections'] = [];
        $settings['blocks'] = ['lead'];
        $settings['show_picks'] = false;
        $this->putJson($api, $settings)->assertOk();
        $this->get('/index')->assertDontSeeText('已安装应用')->assertDontSeeText('编辑精选')->assertDontSeeText('图文专栏');
        $this->putJson($install, ['installed' => false])->assertOk();
        $this->putJson($install, ['installed' => true])->assertOk();
        $this->get('/index')->assertSeeText('本周封面');
        auth()->logout();
        $this->putJson($api, $settings)->assertUnauthorized();
    }
}
