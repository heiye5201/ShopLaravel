<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_endpoints_require_login(): void
    {
        $this->getJson('/api/v1/admin/shop/pages')->assertUnauthorized();
        $this->postJson('/api/v1/admin/shop/pages', [])->assertUnauthorized();
        $this->patchJson('/api/v1/admin/shop/pages/1', [])->assertUnauthorized();
    }

    public function test_both_kinds_can_be_created_listed_and_updated(): void
    {
        $this->actingAs(User::factory()->create());
        $custom = ['kind' => 'custom', 'title' => '关于我们', 'status' => 'published', 'content' => '我们的品牌故事'];
        $id = $this->postJson('/api/v1/admin/shop/pages', $custom)->assertCreated()
            ->assertJsonPath('data.title', '关于我们')->assertJsonPath('data.policy_type', null)->json('data.id');
        $policy = ['kind' => 'policy', 'title' => '隐私条款', 'status' => 'draft', 'policy_type' => 'privacy', 'content' => '个人信息保护说明'];
        $policyId = $this->postJson('/api/v1/admin/shop/pages', $policy)->assertCreated()->assertJsonPath('data.policy_type', 'privacy')->json('data.id');
        $this->assertDatabaseHas('shop_pages', ['id' => $id, ...$custom]);
        $this->assertDatabaseHas('shop_pages', ['id' => $policyId, ...$policy]);
        $this->getJson('/api/v1/admin/shop/pages')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonFragment(['title' => '关于我们'])->assertJsonFragment(['title' => '隐私条款']);
        $this->patchJson('/api/v1/admin/shop/pages/'.$id, array_replace($custom, ['status' => 'draft', 'title' => '品牌介绍']))
            ->assertOk()->assertJsonPath('data.title', '品牌介绍')->assertJsonPath('data.status', 'draft');
        $this->patchJson('/api/v1/admin/shop/pages/'.$policyId, array_replace($policy, ['content' => '更新后的条款内容']))
            ->assertOk()->assertJsonPath('data.content', '更新后的条款内容');
        $this->getJson('/api/v1/admin/shop/pages')->assertJsonFragment(['content' => '更新后的条款内容']);
        $this->assertDatabaseCount('shop_pages', 2);
    }

    public function test_invalid_pages_are_rejected_and_kinds_cannot_be_changed(): void
    {
        $this->actingAs(User::factory()->create());
        $this->postJson('/api/v1/admin/shop/pages', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['kind', 'title', 'status', 'content']);
        $policy = ['kind' => 'policy', 'title' => '退款条款', 'status' => 'draft', 'content' => '内容'];
        $this->postJson('/api/v1/admin/shop/pages', $policy)->assertUnprocessable()->assertJsonValidationErrors('policy_type');
        $this->postJson('/api/v1/admin/shop/pages', [...$policy, 'policy_type' => 'invalid'])->assertUnprocessable();
        $this->assertDatabaseCount('shop_pages', 0);
        $custom = ['kind' => 'custom', 'title' => '联系我们', 'status' => 'draft', 'content' => '联系方式'];
        $id = $this->postJson('/api/v1/admin/shop/pages', $custom)->assertCreated()->json('data.id');
        $this->patchJson('/api/v1/admin/shop/pages/'.$id, [...$policy, 'policy_type' => 'refund'])
            ->assertUnprocessable()->assertJsonValidationErrors('kind');
        $this->postJson('/api/v1/admin/shop/pages', [...$custom, 'title' => str_repeat('字', 256), 'status' => 'invalid', 'content' => '   '])
            ->assertUnprocessable()->assertJsonValidationErrors(['title', 'status', 'content']);
        $this->assertDatabaseHas('shop_pages', ['id' => $id, ...$custom]);
        $this->patchJson('/api/v1/admin/shop/pages/999999', $custom)->assertNotFound();
    }

    public function test_rich_text_formatting_is_preserved_and_unsafe_html_is_removed(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (['custom', 'policy'] as $kind) {
            $values = ['kind' => $kind, 'title' => '内容测试', 'status' => 'draft', 'policy_type' => 'terms',
                'content' => '<h2>标题</h2><p><strong>加粗</strong></p><script>alert(1)</script><img src="https://example.com/image.png" onerror="alert(1)">'];
            $result = $this->postJson('/api/v1/admin/shop/pages', $values)->assertCreated();
            $content = $result->json('data.content');
            $this->assertStringContainsString('<h2>标题</h2>', $content);
            $this->assertStringContainsString('<strong>加粗</strong>', $content);
            $this->assertStringContainsString('<img src="https://example.com/image.png"', $content);
            $this->assertStringNotContainsString('script', $content);
            $this->assertStringNotContainsString('onerror', $content);
            $this->assertDatabaseHas('shop_pages', ['id' => $result->json('data.id'), 'content' => $content]);
            $this->patchJson('/api/v1/admin/shop/pages/'.$result->json('data.id'), [...$values, 'content' => '<p><br></p>'])
                ->assertUnprocessable()->assertJsonValidationErrors('content');
        }
    }
}
