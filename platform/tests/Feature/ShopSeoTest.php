<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_seo_requires_authentication(): void
    {
        $this->getJson('/api/v1/admin/shop/seo')->assertUnauthorized();
        $this->putJson('/api/v1/admin/shop/seo', [])->assertUnauthorized();
    }

    public function test_settings_are_saved_read_updated_and_cleared(): void
    {
        $this->actingAs(User::factory()->create());
        $empty = ['title' => '', 'description' => '', 'keywords' => ''];
        $this->getJson('/api/v1/admin/shop/seo')->assertOk()->assertExactJson(['data' => $empty]);
        $values = ['title' => '商城主页', 'description' => '商城的SEO详情', 'keywords' => '商城,商品'];
        $this->putJson('/api/v1/admin/shop/seo', $values)->assertOk()->assertExactJson(['data' => $values]);
        $this->assertDatabaseHas('shop_seo_settings', ['id' => 1, ...$values]);
        $this->getJson('/api/v1/admin/shop/seo')->assertOk()->assertExactJson(['data' => $values]);
        $values['title'] = '新的标题';
        $this->putJson('/api/v1/admin/shop/seo', $values)->assertOk();
        $this->getJson('/api/v1/admin/shop/seo')->assertJsonPath('data.title', '新的标题');
        $this->assertDatabaseCount('shop_seo_settings', 1);
        $this->putJson('/api/v1/admin/shop/seo', $empty)->assertOk()->assertExactJson(['data' => $empty]);
        $this->getJson('/api/v1/admin/shop/seo')->assertExactJson(['data' => $empty]);
    }

    public function test_invalid_input_does_not_overwrite_saved_settings(): void
    {
        $this->actingAs(User::factory()->create());
        $values = ['title' => '保留标题', 'description' => '详情', 'keywords' => '关键词'];
        $this->putJson('/api/v1/admin/shop/seo', $values)->assertOk();
        $this->putJson('/api/v1/admin/shop/seo', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'description', 'keywords']);
        $this->putJson('/api/v1/admin/shop/seo', [
            'title' => str_repeat('a', 76),
            'description' => str_repeat('a', 321),
            'keywords' => ['invalid'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['title', 'description', 'keywords']);
        $this->getJson('/api/v1/admin/shop/seo')->assertExactJson(['data' => $values]);
    }

    public function test_character_and_keyword_limits_are_enforced_without_losing_saved_values(): void
    {
        $this->actingAs(User::factory()->create());
        $keywords = array_map(fn (int $index): string => '关键词'.$index, range(1, 10));
        $values = [
            'title' => str_repeat('标', 74).'😀',
            'description' => str_repeat('详', 320),
            'keywords' => implode(',', $keywords),
        ];
        $this->putJson('/api/v1/admin/shop/seo', $values)->assertOk()->assertExactJson(['data' => $values]);
        foreach ([
            ['title' => $values['title'].'字'],
            ['description' => $values['description'].'字'],
            ['keywords' => $values['keywords'].',第十一个'],
        ] as $invalid) {
            $this->putJson('/api/v1/admin/shop/seo', array_replace($values, $invalid))
                ->assertUnprocessable()->assertJsonValidationErrors(array_keys($invalid));
            $this->getJson('/api/v1/admin/shop/seo')->assertExactJson(['data' => $values]);
        }
        $this->putJson('/api/v1/admin/shop/seo', array_replace($values, [
            'keywords' => $values['keywords'].'， 关键词1 ,,',
        ]))->assertOk()->assertExactJson(['data' => $values]);
    }
}
