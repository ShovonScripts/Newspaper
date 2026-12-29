<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Router;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class SecurityAndHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_codebase_never_uses_cache_tags(): void
    {
        foreach ([base_path('app'), base_path('routes')] as $dir) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }
                $contents = (string) file_get_contents($file->getPathname());
                $codeOnly = '';
                foreach (token_get_all($contents) as $token) {
                    if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                        continue;
                    }
                    $codeOnly .= is_array($token) ? $token[1] : $token;
                }
                $this->assertStringNotContainsString(
                    'Cache::tags(',
                    $codeOnly,
                    "Forbidden Cache::tags() found in {$file->getPathname()}"
                );
            }
        }
    }

    public function test_security_headers_are_present_on_public_api_and_admin_login(): void
    {
        foreach (['/', '/api/v1/news/breaking', '/admin/login'] as $uri) {
            $this->get($uri)
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Permissions-Policy', 'camera=(), geolocation=(), microphone=(self)');
        }
    }

    public function test_csrf_middleware_is_registered_on_web_group(): void
    {
        /** @var \Illuminate\Foundation\Http\Kernel $kernel */
        $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
        $groups = $kernel->getMiddlewareGroups();

        $this->assertArrayHasKey('web', $groups);
        $this->assertContains(ValidateCsrfToken::class, $groups['web']);
    }

    public function test_static_page_body_html_is_sanitized_against_xss(): void
    {
        $editor = User::where('role', 'editor')->firstOrFail();

        $this->actingAs($editor)->post('/admin/pages', [
            'slug' => 'xss-audit-page',
            'title_bn' => 'নিরাপত্তা পরীক্ষা',
            'body_html' => '<script>alert(1)</script><p>নিরাপদ পেজ</p>',
            'is_active' => 1,
        ])->assertRedirect(route('admin.pages.index'));

        $page = Page::where('slug', 'xss-audit-page')->firstOrFail();
        $this->assertStringNotContainsString('<script', $page->body_html);
        $this->assertStringContainsString('<p>নিরাপদ পেজ</p>', $page->body_html);
    }

    public function test_core_web_vitals_hints_and_island_scoping(): void
    {
        $home = $this->get('/')->assertOk();
        $home->assertSee('fetchpriority="high"', false)
            ->assertSee('loading="eager"', false)
            ->assertSee('loading="lazy"', false)
            ->assertDontSee('data-island="BangladeshMap"', false)
            ->assertDontSee('data-island="BanglaConverter"', false)
            ->assertDontSee('data-island="ArticleToolbar"', false);

        $article = Article::published()->with('category', 'subcategory')->firstOrFail();
        $detail = $this->get($article->url)->assertOk();
        $detail->assertSee('fetchpriority="high"', false)
            ->assertSee('data-island="ArticleToolbar"', false)
            ->assertDontSee('data-island="BangladeshMap"', false)
            ->assertDontSee('data-island="BanglaConverter"', false);
    }

    public function test_custom_bangla_404_error_page_renders(): void
    {
        $this->get('/non-existent-category-xyz')
            ->assertNotFound()
            ->assertSee('পৃষ্ঠাটি পাওয়া যায়নি', false);
    }
}
