<?php

namespace Tests\Feature;

use Modules\News\Models\NewsArticle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_publish_edit_and_withdraw(): void
    {
        $api = '/api/v1/admin/apps/news/articles';
        $install = '/api/v1/admin/apps/news';
        $this->get('/news')->assertNotFound();
        $this->actingAs(User::factory()->create());
        $this->getJson($api)->assertNotFound();
        $this->putJson($install, ['installed' => true])->assertOk();
        auth()->logout();
        $this->get('/news')->assertOk()->assertSeeText('全部新闻');
        $data = [
            'section' => '科技', 'title' => '科技栏目新文章', 'intro' => '本期导语',
            'image' => '/images/journal/moon.svg', 'published' => false,
            'body' => '<p>这里是测试正文</p><script>ignoreMe()</script>',
        ];
        $this->getJson($api)->assertUnauthorized();
        $this->postJson($api, $data)->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->getJson($api)->assertOk()->assertJsonCount(4, 'data');
        $this->postJson($api, ['body' => '<p><br></p>'] + $data)->assertUnprocessable();
        $id = $this->postJson($api, $data)->assertCreated()->json('data.id');
        $this->getJson("$api/$id")->assertJsonPath('data.published_at', null);
        $this->get('/index')->assertOk()->assertDontSeeText($data['title']);
        $this->get("/news/$id")->assertNotFound();
        $data['published'] = true;
        $this->patchJson("$api/$id", $data)->assertOk();
        $this->get('/index')->assertSeeInOrder([$data['title'], '编辑精选'])->assertSee("/news/$id");
        $this->get('/index?section='.urlencode('科技'))->assertSeeText($data['title'])->assertDontSeeText('沿着海岸线');
        $this->get("/news/$id")->assertOk()->assertSeeText('这里是测试正文')->assertDontSee('ignoreMe');
        $data['title'] = '更新后的标题';
        $this->patchJson("$api/$id", $data)->assertOk();
        $this->get("/news/$id")->assertSeeText($data['title']);
        $data['published'] = false;
        $this->patchJson("$api/$id", $data)->assertOk();
        $this->putJson($install, ['installed' => false])->assertOk();
        $this->get('/index')->assertDontSeeText('编辑精选');
        $this->get('/news/1')->assertNotFound();
        $this->getJson($api)->assertNotFound();
        $this->putJson($install, ['installed' => true])->assertOk();
        $this->getJson("$api/$id")->assertJsonPath('data.title', $data['title']);
        auth()->logout();
        $this->get("/news/$id")->assertNotFound();
        $this->get('/index')->assertDontSeeText($data['title']);
        NewsArticle::query()->update(['published_at' => null]);
        $this->get('/index')->assertOk()->assertSeeText('暂无已发布的新闻');
    }
}
