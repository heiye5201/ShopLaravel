<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Admin\Models\MediaFile;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/admin/files';

    private function png(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aX1sAAAAASUVORK5CYII=');
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_files_are_private_to_manage_and_product_images_are_indexed(): void
    {
        $this->getJson(self::API)->assertUnauthorized();
        $this->postJson(self::API)->assertUnauthorized();
        $this->postJson(self::API.'/chunks')->assertUnauthorized();
        $this->postJson(self::API.'/groups')->assertUnauthorized();
        $this->patchJson(self::API.'/group')->assertUnauthorized();
        $user = User::factory()->create();
        $this->actingAs($user);
        $url = $this->postJson('/api/v1/admin/product-images', [
            'image' => UploadedFile::fake()->createWithContent('产品.png', $this->png()),
        ])->assertCreated()->json('data.url');
        $this->getJson(self::API.'?group=0&type=image&size=small')->assertOk()
            ->assertJsonPath('data.0.url', $url)->assertJsonPath('data.0.name', '产品.png')
            ->assertJsonPath('data.0.uploaded_by', $user->id)->assertJsonPath('summary.ungrouped', 1);
        $group = $this->postJson(self::API.'/groups', ['name' => '新品'])->assertCreated()->json('data.id');
        $this->postJson(self::API.'/groups', ['name' => '新品'])->assertUnprocessable();
        $this->patchJson(self::API.'/group', ['ids' => [MediaFile::sole()->id], 'group_id' => $group])->assertOk();
        $this->getJson(self::API.'?group='.$group)->assertJsonPath('groups.0.count', 1)->assertJsonPath('meta.total', 1);
        $this->getJson(self::API.'?group=0')->assertJsonPath('meta.total', 0);
        $this->getJson(self::API.'?search=missing')->assertJsonPath('meta.total', 0);
        $this->getJson(self::API.'?type=video')->assertJsonPath('meta.total', 0);
        $this->getJson(self::API.'?to=2000-01-01')->assertJsonPath('meta.total', 0);
        $this->getJson(self::API.'?size=large')->assertJsonPath('meta.total', 0);
    }

    public function test_media_upload_validates_content_and_import_is_idempotent(): void
    {
        $this->actingAs(User::factory()->create());
        $this->postJson(self::API, ['file' => UploadedFile::fake()->createWithContent('bad.jpg', 'not an image')])->assertUnprocessable();
        $this->postJson(self::API, ['file' => UploadedFile::fake()->createWithContent('pic.png', $this->png())])->assertCreated();
        $this->postJson(self::API, ['file' => UploadedFile::fake()->createWithContent('clip.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom")])
            ->assertCreated()->assertJsonPath('data.type', 'video');
        Storage::disk('public')->put('products/old.png', $this->png());
        $this->artisan('media:import')->assertSuccessful();
        $this->artisan('media:import')->assertSuccessful();
        $this->assertDatabaseCount('media_files', 3);
        $this->assertDatabaseHas('media_files', ['path' => 'products/old.png', 'name' => 'old.png']);
    }

    public function test_chunks_are_private_until_complete_and_invalid_offsets_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $content = $this->png().str_repeat('a', 2200000);
        $params = ['upload' => (string) Str::uuid(), 'name' => 'large.png', 'total' => strlen($content)];
        foreach (str_split($content, 750000) as $i => $piece) {
            $params['offset'] = $i * 750000;
            $params['chunk'] = UploadedFile::fake()->createWithContent('part.bin', $piece);
            $response = $this->postJson(self::API.'/chunks', $params);
            if ($i < 2) {
                $response->assertOk();
                $this->assertDatabaseCount('media_files', 0);
                $this->assertEmpty(Storage::disk('public')->allFiles());
                $this->postJson(self::API.'/chunks', ['offset' => 3] + $params)->assertStatus(409);
            } else {
                $response->assertCreated()->assertJsonPath('data.name', 'large.png');
            }
        }
        $this->assertEmpty(Storage::disk('local')->allFiles());
        $this->assertSame($content, Storage::disk('public')->get(MediaFile::sole()->path));
    }

    public function test_media_url_import_is_bounded_and_duplicates_keep_their_group(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://1.1.1.1/photo.png' => fn () => Http::response($this->png(), 200),
            'https://1.1.1.1/redirect' => Http::response('', 302, ['Location' => 'https://example.org']),
        ]);
        $endpoint = self::API.'/url';
        $this->postJson($endpoint)->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $group = $this->postJson(self::API.'/groups', ['name' => '照片'])->json('data.id');
        $this->postJson($endpoint, ['url' => 'http://127.0.0.1/file', 'type' => 'image'])->assertUnprocessable();
        Http::assertNothingSent();
        $this->postJson($endpoint, ['url' => 'https://1.1.1.1/redirect', 'type' => 'image'])->assertUnprocessable();
        $url = 'https://1.1.1.1/photo.png';
        $this->postJson($endpoint, ['url' => $url, 'type' => 'video'])->assertUnprocessable()
            ->assertJsonPath('errors.file.0', '文件内容与所选类型不符。');
        $result = $this->postJson($endpoint, ['url' => $url, 'type' => 'image', 'group_id' => $group])
            ->assertCreated()->assertJsonPath('duplicate', false)->json('data');
        $this->postJson(self::API, ['file' => UploadedFile::fake()->createWithContent('different.png', $this->png())])
            ->assertOk()->assertJsonPath('duplicate', true)->assertJsonPath('data.id', $result['id'])
            ->assertJsonPath('data.group_id', $group);
        $this->assertDatabaseCount('media_files', 1);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_image_limit_is_exclusive(): void
    {
        $this->actingAs(User::factory()->create());
        $file = UploadedFile::fake()->createWithContent('large.png', $this->png())->size(8192);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(\Modules\Admin\Services\MediaLibrary::class)->store($file, 'large.png', 1);
    }
}
