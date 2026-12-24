<?php

namespace Tests\Feature;

use Tests\TestCase;

class NotFoundPageTest extends TestCase
{
    public function test_missing_page_has_a_custom_view_and_a_link_home(): void
    {
        $this->get('/missing-page-preview')->assertNotFound()
            ->assertSeeText('这一页，迷航了')
            ->assertSee('/images/journal/lighthouse.svg')
            ->assertSee('href="/index"', false);
    }

    public function test_api_not_found_still_returns_json(): void
    {
        $this->getJson('/api/missing-page-preview')->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertDontSee('lighthouse.svg');
    }
}
