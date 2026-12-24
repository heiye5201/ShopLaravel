<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_preferences_and_home_logos(): void
    {
        $api = '/api/v1/admin/apps/tank-battle';
        $this->patchJson($api, ['enabled' => true])->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->patchJson($api, ['pinned' => true])->assertNotFound();
        $this->putJson('/api/v1/admin/apps/news', ['installed' => true])->assertOk();
        $this->putJson($api, ['installed' => true])->assertOk();
        $this->patchJson($api, ['in_navigation' => true, 'pinned' => true])
            ->assertOk()->assertJsonPath('data.0.slug', 'tank-battle');
        $this->getJson('/api/v1/admin/navigation')->assertJsonPath('shortcuts.0.slug', 'tank-battle');
        $this->get('/index')->assertSeeInOrder(['/images/apps/tank-battle.svg', '/images/apps/news.svg']);
        $this->patchJson($api, ['enabled' => false])->assertOk()->assertJsonPath('data.0.installed', true);
        $this->get('/index')->assertDontSee('/images/apps/tank-battle.svg');
        $this->get('/apps/tank-battle/play')->assertNotFound();
        $this->getJson('/api/v1/admin/navigation')->assertJsonCount(0, 'shortcuts');
        $this->patchJson($api, ['enabled' => true])->assertOk();
        $this->get('/apps/tank-battle/play')->assertOk();
        $this->patchJson('/api/v1/admin/apps/news', ['enabled' => false])->assertOk();
        $this->get('/news')->assertNotFound();
        $this->get('/index')->assertOk()->assertDontSee('/images/apps/news.svg')->assertSee('/images/apps/tank-battle.svg');
    }

    public function test_installation_controls_home_and_game_access(): void
    {
        $api = '/api/v1/admin/apps/tank-battle';
        $url = '/apps/tank-battle/play';
        $this->getJson('/api/v1/admin/apps')->assertUnauthorized();
        $this->putJson($api, ['installed' => true])->assertUnauthorized();
        $this->get('/index')->assertOk()->assertDontSee($url);
        $this->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create());
        $this->putJson('/api/v1/admin/apps/admin', ['installed' => true])->assertNotFound();
        $this->putJson($api, [])->assertUnprocessable();
        $this->getJson('/api/v1/admin/apps')->assertJsonFragment(['slug' => 'tank-battle', 'installed' => false]);
        foreach ([true, true, false, true] as $installed) {
            $this->putJson($api, compact('installed'))->assertOk()->assertJsonFragment(['installed' => $installed]);
            $this->assertDatabaseCount('installed_apps', (int) $installed);
            $this->get($url)->assertStatus($installed ? 200 : 404);
            $this->get('/apps/tank-battle/game.js')->assertStatus($installed ? 200 : 404);
            if (! $installed) {
                $this->get('/index')->assertDontSee($url);
            }
        }
        auth()->logout();
        $this->get('/index')->assertSee($url)->assertSeeText('钢铁前线 · 坦克大战');
        $this->get($url)->assertOk();
        $this->get('/apps/tank-battle/vue.global.prod.js')->assertOk();
        $this->get('/apps/tank-battle/other.js')->assertNotFound();
    }
}
