<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Category;
use App\Models\PhotoGallery;
use App\Models\SiteSetting;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SeoSchemaService
{
    /**
     * @return array<string, string|null>
     */
    private function settings(): array
    {
        try {
            if (! Schema::hasTable('site_settings')) {
                return [];
            }

            return Cache::remember(
                CacheKeys::SITE_SETTINGS,
                now()->addHours(24),
                fn (): array => SiteSetting::query()->pluck('value', 'key')->all()
            );
        } catch (Throwable) {
            return [];
        }
    }

    private function siteName(): string
    {
        $settings = $this->settings();
        $name = trim((string) ($settings['site_name_bn'] ?? ''));

        return $name !== '' ? $name : (string) config('news.brand.name_bn', 'বাংলা মেইল');
    }

    private function publisherLogoUrl(string $siteUrl): string
    {
        $settings = $this->settings();
        $custom = ltrim((string) ($settings['custom_logo_path'] ?? ''), '/');
        if ($custom !== '' && is_file(public_path($custom))) {
            return $siteUrl.'/'.$custom;
        }

        return $siteUrl.'/images/logo.svg';
    }

    /**
     * @return array<string, mixed>
     */
    public function forHome(): array
    {
        $settings = $this->settings();
        $siteName = $this->siteName();
        $siteUrl = rtrim(url('/'), '/');
        $customMetaDesc = trim((string) ($settings['meta_description'] ?? ''));
        $description = $customMetaDesc !== ''
            ? $customMetaDesc
            : 'বাংলাদেশ ও বিশ্বের সর্বশেষ সংবাদ, রাজনীতি, অর্থনীতি, খেলাধুলা, বিনোদন ও তথ্য-প্রযুক্তির নির্ভরযোগ্য বাংলা নিউজ পোর্টাল।';

        return [
            'title' => "{$siteName}: আজকের খবর, সর্বশেষ খবর, ব্রেকিং নিউজ, বাংলা নিউজ",
            'description' => $description,
            'canonical' => $siteUrl.'/',
            'og' => [
                'type' => 'website',
                'locale' => (string) config('news.brand.locale', 'bn_BD'),
                'site_name' => $siteName,
                'title' => $siteName,
                'description' => $description,
                'url' => $siteUrl.'/',
                'image' => url('/images/placeholder-16x9.jpg'),
                'image_width' => 1200,
                'image_height' => 625,
            ],
            'twitter' => [
                'card' => 'summary_large_image',
                'title' => $siteName,
                'description' => $description,
                'image' => url('/images/placeholder-16x9.jpg'),
            ],
            'json_ld' => [
                $this->organizationSchema($siteName, $siteUrl),
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'WebSite',
                    'name' => $siteName,
                    'url' => $siteUrl.'/',
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => $siteUrl.'/search?q={search_term_string}',
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function forCategory(Category $category): array
    {
        $siteName = $this->siteName();
        $title = $category->meta_title ?: "{$category->name_bn} | {$siteName}";
        $description = $category->meta_description ?: "{$category->name_bn} সম্পর্কিত সর্বশেষ সংবাদ ও বিশ্লেষণ পড়ুন {$siteName}-এ।";
        $canonical = url("/{$category->slug}");

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'og' => [
                'type' => 'website',
                'locale' => (string) config('news.brand.locale', 'bn_BD'),
                'site_name' => $siteName,
                'title' => $title,
                'description' => $description,
                'url' => $canonical,
                'image' => url('/images/placeholder-16x9.jpg'),
                'image_width' => 1200,
                'image_height' => 625,
            ],
            'twitter' => [
                'card' => 'summary_large_image',
                'title' => $title,
                'description' => $description,
                'image' => url('/images/placeholder-16x9.jpg'),
            ],
            'json_ld' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => $siteName, 'item' => url('/')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $category->name_bn, 'item' => $canonical],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function forArticle(Article $article): array
    {
        $article->loadMissing(['category', 'subcategory', 'author']);
        $siteName = $this->siteName();
        $siteUrl = rtrim(url('/'), '/');
        $canonical = url($article->url);
        $title = $article->meta_title ?: $article->title;
        $description = $article->meta_description
            ?: $article->excerpt
            ?: mb_substr(strip_tags($article->body_html), 0, 160);
        $ogImage = url("/img/og-banner/{$article->id}");
        $publishedIso = ($article->published_at ?? $article->created_at ?? now())->utc()->toIso8601ZuluString();
        $modifiedIso = ($article->updated_at ?? $article->published_at ?? now())->utc()->toIso8601ZuluString();

        $breadcrumbs = [
            ['@type' => 'ListItem', 'position' => 1, 'name' => $siteName, 'item' => $siteUrl.'/'],
        ];
        if ($article->category) {
            $breadcrumbs[] = [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => $article->category->name_bn,
                'item' => url("/{$article->category->slug}"),
            ];
        }
        $breadcrumbs[] = [
            '@type' => 'ListItem',
            'position' => count($breadcrumbs) + 1,
            'name' => $article->title,
            'item' => $canonical,
        ];

        return [
            'title' => "{$title} | {$siteName}",
            'description' => $description,
            'canonical' => $canonical,
            'og' => [
                'type' => 'article',
                'locale' => (string) config('news.brand.locale', 'bn_BD'),
                'site_name' => $siteName,
                'title' => $title,
                'description' => $description,
                'url' => $canonical,
                'image' => $ogImage,
                'image_width' => 1200,
                'image_height' => 625,
            ],
            'twitter' => [
                'card' => 'summary_large_image',
                'title' => $title,
                'description' => $description,
                'image' => $ogImage,
            ],
            'json_ld' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'NewsArticle',
                    'headline' => $article->title,
                    'description' => $description,
                    'image' => [$ogImage],
                    'datePublished' => $publishedIso,
                    'dateModified' => $modifiedIso,
                    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
                    'author' => [
                        '@type' => 'Person',
                        'name' => $article->author?->name_bn ?: ($article->reporter_name ?: 'ডেস্ক রিপোর্ট'),
                    ],
                    'publisher' => [
                        '@type' => 'NewsMediaOrganization',
                        'name' => $siteName,
                        'logo' => [
                            '@type' => 'ImageObject',
                            'url' => $this->publisherLogoUrl($siteUrl),
                        ],
                    ],
                ],
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => $breadcrumbs,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function forGallery(PhotoGallery $gallery): array
    {
        $gallery->loadMissing(['category', 'coverMedia', 'items.media']);
        $siteName = $this->siteName();
        $siteUrl = rtrim(url('/'), '/');
        $canonical = url($gallery->url);
        $description = $gallery->description
            ? mb_substr(strip_tags($gallery->description), 0, 160)
            : "{$gallery->title} — {$siteName} ছবিঘরে দেখুন।";
        $coverPath = $gallery->cover_path;
        $ogImage = $coverPath
            ? url('/img/resize/hero_xl/'.ltrim($coverPath, '/'))
            : url('/images/placeholder-16x9.jpg');

        $images = $gallery->items->map(fn ($item): array => [
            '@type' => 'ImageObject',
            'contentUrl' => $item->media?->path ? url('/img/resize/hero_xl/'.ltrim($item->media->path, '/')) : $ogImage,
            'caption' => $item->caption ?: $gallery->title,
        ])->values()->all();

        $breadcrumbs = [
            ['@type' => 'ListItem', 'position' => 1, 'name' => $siteName, 'item' => $siteUrl.'/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'ছবিঘর', 'item' => url('/photo')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $gallery->title, 'item' => $canonical],
        ];

        return [
            'title' => "{$gallery->title} | ছবিঘর | {$siteName}",
            'description' => $description,
            'canonical' => $canonical,
            'og' => [
                'type' => 'article',
                'locale' => (string) config('news.brand.locale', 'bn_BD'),
                'site_name' => $siteName,
                'title' => $gallery->title,
                'description' => $description,
                'url' => $canonical,
                'image' => $ogImage,
                'image_width' => 1200,
                'image_height' => 625,
            ],
            'twitter' => [
                'card' => 'summary_large_image',
                'title' => $gallery->title,
                'description' => $description,
                'image' => $ogImage,
            ],
            'json_ld' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'ImageGallery',
                    'name' => $gallery->title,
                    'description' => $description,
                    'url' => $canonical,
                    'datePublished' => ($gallery->published_at ?? $gallery->created_at ?? now())->utc()->toIso8601ZuluString(),
                    'image' => $images ?: [$ogImage],
                ],
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => $breadcrumbs,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function forSimplePage(string $title, string $description, string $path): array
    {
        $siteName = $this->siteName();
        $siteUrl = rtrim(url('/'), '/');
        $canonical = $siteUrl.'/'.ltrim($path, '/');

        return [
            'title' => "{$title} | {$siteName}",
            'description' => $description,
            'canonical' => $canonical,
            'og' => [
                'type' => 'website',
                'locale' => (string) config('news.brand.locale', 'bn_BD'),
                'site_name' => $siteName,
                'title' => $title,
                'description' => $description,
                'url' => $canonical,
                'image' => url('/images/placeholder-16x9.jpg'),
                'image_width' => 1200,
                'image_height' => 625,
            ],
            'twitter' => [
                'card' => 'summary_large_image',
                'title' => $title,
                'description' => $description,
                'image' => url('/images/placeholder-16x9.jpg'),
            ],
            'json_ld' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => $siteName, 'item' => $siteUrl.'/'],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $title, 'item' => $canonical],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function organizationSchema(string $siteName, string $siteUrl): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'NewsMediaOrganization',
            '@id' => "{$siteUrl}/#organization",
            'name' => $siteName,
            'url' => "{$siteUrl}/",
            'logo' => [
                '@type' => 'ImageObject',
                'url' => $this->publisherLogoUrl($siteUrl),
            ],
            'sameAs' => [],
        ];
    }
}
