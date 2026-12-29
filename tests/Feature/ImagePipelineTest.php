<?php

namespace Tests\Feature;

use App\Models\Article;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImagePipelineTest extends TestCase
{
    use RefreshDatabase;

    private array $filesToClean = [];

    protected function tearDown(): void
    {
        foreach ($this->filesToClean as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        parent::tearDown();
    }

    public function test_whitelisted_resize_preset_creates_static_webp_cache(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/img/resize/thumb_sm/media/demo/demo-1.jpg');
        $response->assertOk();
        $this->assertSame('image/webp', $response->headers->get('Content-Type'));

        $cached = public_path('cache/img/resize/thumb_sm/media/demo/demo-1.jpg');
        $this->filesToClean[] = $cached;
        $this->assertFileExists($cached);

        [$width, $height] = getimagesize($cached);
        $this->assertSame(160, $width);
        $this->assertSame(90, $height);
    }

    public function test_unknown_preset_and_path_traversal_are_rejected(): void
    {
        $this->get('/img/resize/huge_custom/media/demo/demo-1.jpg')->assertNotFound();
        $this->get('/img/resize/thumb_sm/../../.env')->assertNotFound();
        $this->get('/img/resize/thumb_sm/media/../demo/demo-1.jpg')->assertNotFound();
    }

    public function test_og_banner_generates_1200x625_jpeg_cache(): void
    {
        $this->seed(DatabaseSeeder::class);
        $article = Article::published()->firstOrFail();

        $response = $this->get("/img/og-banner/{$article->id}");
        $response->assertOk();
        $this->assertSame('image/jpeg', $response->headers->get('Content-Type'));

        $cached = public_path("cache/img/og-banner/{$article->id}.jpg");
        $this->filesToClean[] = $cached;
        $this->assertFileExists($cached);

        [$width, $height] = getimagesize($cached);
        $this->assertSame(1200, $width);
        $this->assertSame(625, $height);
    }
}
