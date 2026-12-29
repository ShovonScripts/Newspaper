<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Category;

class SeoSchemaService
{
    /**
     * @return array<string, mixed>
     */
    public function forHome(): array
    {
        $siteName = (string) config('news.brand.name_bn', 'বাংলা মেইল');
        $siteUrl = rtrim(url('/'), '/');
        $description = 'বাংলাদেশ ও বিশ্বের সর্বশেষ সংবাদ, রাজনীতি, অর্থনীতি, খেলাধুলা, বিনোদন ও তথ্য-প্রযুক্তির নির্ভরযোগ্য বাংলা নিউজ পোর্টাল।';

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
        $siteName = (string) config('news.brand.name_bn', 'বাংলা মেইল');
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
        $siteName = (string) config('news.brand.name_bn', 'বাংলা মেইল');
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
                            'url' => url('/images/logo.svg'),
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
                'url' => "{$siteUrl}/images/logo.svg",
            ],
            'sameAs' => [],
        ];
    }
}
