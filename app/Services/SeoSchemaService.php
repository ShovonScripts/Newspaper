<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Category;
use App\Models\PhotoGallery;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SeoSchemaService
{
    public const DEFAULT_ROBOTS = 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';

    /**
     * @return array<string, string|null>
     */
    public function settings(): array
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

    public function siteName(): string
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
            'keywords' => trim((string) ($settings['meta_keywords'] ?? '')),
            'canonical' => $siteUrl.'/',
            'robots' => self::DEFAULT_ROBOTS,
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
                    '@id' => "{$siteUrl}/#website",
                    'name' => $siteName,
                    'alternateName' => trim((string) ($settings['site_name_en'] ?? 'Bangla Mail')),
                    'url' => $siteUrl.'/',
                    'inLanguage' => 'bn-BD',
                    'publisher' => ['@id' => "{$siteUrl}/#organization"],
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
            'robots' => self::DEFAULT_ROBOTS,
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
                    '@type' => 'CollectionPage',
                    'name' => $category->name_bn,
                    'description' => $description,
                    'url' => $canonical,
                    'inLanguage' => 'bn-BD',
                ],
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
    public function forSubcategory(Category $parent, Category $subcategory): array
    {
        $siteName = $this->siteName();
        $title = $subcategory->meta_title ?: "{$subcategory->name_bn} | {$parent->name_bn} | {$siteName}";
        $description = $subcategory->meta_description
            ?: "{$subcategory->name_bn} ({$parent->name_bn}) সম্পর্কিত সর্বশেষ সংবাদ ও বিশ্লেষণ পড়ুন {$siteName}-এ।";
        $canonical = url("/{$parent->slug}/{$subcategory->slug}");

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => self::DEFAULT_ROBOTS,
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
                    '@type' => 'CollectionPage',
                    'name' => $subcategory->name_bn,
                    'description' => $description,
                    'url' => $canonical,
                    'inLanguage' => 'bn-BD',
                ],
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => $siteName, 'item' => url('/')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $parent->name_bn, 'item' => url("/{$parent->slug}")],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => $subcategory->name_bn, 'item' => $canonical],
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
        $article->loadMissing(['category', 'subcategory', 'author', 'tags', 'district', 'featuredImage']);
        $siteName = $this->siteName();
        $siteUrl = rtrim(url('/'), '/');
        $canonical = ! empty($article->canonical_url) && filter_var($article->canonical_url, FILTER_VALIDATE_URL)
            ? $article->canonical_url
            : url($article->url);
        $title = $article->meta_title ?: $article->title;
        $ogTitle = $article->og_title ?: $title;
        $description = $article->meta_description
            ?: $article->excerpt
            ?: mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $article->body_html)) ?? ''), 0, 160);
        $ogDescription = $article->og_description ?: $description;
        $ogImage = url("/img/og-banner/{$article->id}");
        $publishedAt = $article->published_at ?? $article->created_at ?? now();
        $publishedIso = $publishedAt->utc()->toIso8601ZuluString();
        $modifiedIso = ($article->updated_at ?? $publishedAt)->utc()->toIso8601ZuluString();

        $plainText = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $article->body_html)) ?? '');
        $wordCount = $plainText === '' ? 0 : count(array_filter(preg_split('/\s+/u', $plainText) ?: [], fn ($w) => $w !== ''));
        $readMinutes = max(1, (int) ceil($wordCount / 180));

        $breadcrumbs = [
            ['@type' => 'ListItem', 'position' => 1, 'name' => $siteName, 'item' => $siteUrl.'/'],
        ];
        if ($article->category) {
            $breadcrumbs[] = [
                '@type' => 'ListItem',
                'position' => count($breadcrumbs) + 1,
                'name' => $article->category->name_bn,
                'item' => url("/{$article->category->slug}"),
            ];
            if ($article->subcategory) {
                $breadcrumbs[] = [
                    '@type' => 'ListItem',
                    'position' => count($breadcrumbs) + 1,
                    'name' => $article->subcategory->name_bn,
                    'item' => url("/{$article->category->slug}/{$article->subcategory->slug}"),
                ];
            }
        }
        $breadcrumbs[] = [
            '@type' => 'ListItem',
            'position' => count($breadcrumbs) + 1,
            'name' => $article->title,
            'item' => $canonical,
        ];

        $authorSchema = [
            '@type' => 'Person',
            'name' => $article->author?->name_bn ?: ($article->reporter_name ?: 'ডেস্ক রিপোর্ট'),
        ];
        if ($article->author && ! empty($article->author->slug)) {
            $authorSchema['url'] = url("/author/{$article->author->slug}");
        }

        $tagNames = $article->tags->pluck('name_bn')->filter()->values()->all();
        $keywordList = array_values(array_unique(array_filter(array_merge(
            $article->focus_keyword ? [trim($article->focus_keyword)] : [],
            $article->meta_keywords ? array_map('trim', explode(',', $article->meta_keywords)) : [],
            $tagNames
        ))));

        $images = [
            [
                '@type' => 'ImageObject',
                'url' => $ogImage,
                'width' => 1200,
                'height' => 625,
            ],
        ];
        if (! empty($article->featuredImage?->path)) {
            $images[] = [
                '@type' => 'ImageObject',
                'url' => url('/img/resize/hero_xl/'.ltrim($article->featuredImage->path, '/')),
                'width' => 960,
                'height' => 540,
            ];
        }

        $newsArticleSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => mb_substr($article->title, 0, 110),
            'alternativeHeadline' => $article->kicker ?: null,
            'description' => $description,
            'inLanguage' => 'bn-BD',
            'isAccessibleForFree' => true,
            'image' => $images,
            'datePublished' => $publishedIso,
            'dateModified' => $modifiedIso,
            'wordCount' => $wordCount,
            'timeRequired' => "PT{$readMinutes}M",
            'dateline' => $article->district ? "{$article->district->name_bn}, বাংলাদেশ" : 'ঢাকা, বাংলাদেশ',
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
            'author' => $authorSchema,
            'publisher' => [
                '@type' => 'NewsMediaOrganization',
                '@id' => "{$siteUrl}/#organization",
                'name' => $siteName,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => $this->publisherLogoUrl($siteUrl),
                ],
            ],
            'copyrightYear' => (int) $publishedAt->format('Y'),
            'copyrightHolder' => ['@id' => "{$siteUrl}/#organization"],
            'speakable' => [
                '@type' => 'SpeakableSpecification',
                'cssSelector' => ['h1', '.article-body'],
            ],
        ];
        if ($newsArticleSchema['alternativeHeadline'] === null) {
            unset($newsArticleSchema['alternativeHeadline']);
        }
        if ($article->category) {
            $newsArticleSchema['articleSection'] = $article->category->name_bn;
        }
        if ($article->district) {
            $newsArticleSchema['contentLocation'] = [
                '@type' => 'Place',
                'name' => $article->district->name_bn,
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressLocality' => $article->district->name_bn,
                    'addressCountry' => 'BD',
                ],
            ];
        }
        if ($keywordList !== []) {
            $newsArticleSchema['keywords'] = implode(', ', $keywordList);
        }

        $jsonLd = [
            $newsArticleSchema,
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => $breadcrumbs,
            ],
        ];

        // Auto-emit valid FAQPage schema if the editor inserted visible <details><summary> Q&As
        $faqSchema = $this->extractFaqSchema((string) $article->body_html);
        if ($faqSchema !== null) {
            $jsonLd[] = $faqSchema;
        }

        $robots = ! empty($article->meta_robots) ? trim($article->meta_robots) : self::DEFAULT_ROBOTS;

        return [
            'title' => "{$title} | {$siteName}",
            'description' => $description,
            'keywords' => implode(', ', $keywordList),
            'canonical' => $canonical,
            'robots' => $robots,
            'og' => [
                'type' => 'article',
                'locale' => (string) config('news.brand.locale', 'bn_BD'),
                'site_name' => $siteName,
                'title' => $ogTitle,
                'description' => $ogDescription,
                'url' => $canonical,
                'image' => $ogImage,
                'image_width' => 1200,
                'image_height' => 625,
            ],
            'article_meta' => [
                'published_time' => $publishedIso,
                'modified_time' => $modifiedIso,
                'section' => $article->category?->name_bn,
                'tags' => $keywordList,
            ],
            'twitter' => [
                'card' => 'summary_large_image',
                'title' => $ogTitle,
                'description' => $ogDescription,
                'image' => $ogImage,
            ],
            'json_ld' => $jsonLd,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function forAuthor(User $author): array
    {
        $siteName = $this->siteName();
        $siteUrl = rtrim(url('/'), '/');
        $displayName = $author->name_bn ?: $author->name;
        $plainBio = trim(strip_tags((string) ($author->bio ?? '')));
        $description = $plainBio !== '' ? mb_substr($plainBio, 0, 160) : "{$displayName}-এর প্রকাশিত সকল সংবাদ ও প্রতিবেদন পড়ুন {$siteName}-এ।";
        $canonical = url("/author/{$author->slug}");

        $personSchema = [
            '@type' => 'Person',
            'name' => $displayName,
            'url' => $canonical,
        ];
        if (! empty($author->designation_bn)) {
            $personSchema['jobTitle'] = $author->designation_bn;
        }
        if ($plainBio !== '') {
            $personSchema['description'] = $plainBio;
        }

        return [
            'title' => "{$displayName} | {$siteName}",
            'description' => $description,
            'canonical' => $canonical,
            'robots' => self::DEFAULT_ROBOTS,
            'og' => [
                'type' => 'profile',
                'locale' => (string) config('news.brand.locale', 'bn_BD'),
                'site_name' => $siteName,
                'title' => "{$displayName} | {$siteName}",
                'description' => $description,
                'url' => $canonical,
                'image' => url('/images/placeholder-16x9.jpg'),
                'image_width' => 1200,
                'image_height' => 625,
            ],
            'twitter' => [
                'card' => 'summary_large_image',
                'title' => "{$displayName} | {$siteName}",
                'description' => $description,
                'image' => url('/images/placeholder-16x9.jpg'),
            ],
            'json_ld' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'ProfilePage',
                    'mainEntity' => $personSchema,
                ],
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => $siteName, 'item' => $siteUrl.'/'],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $displayName, 'item' => $canonical],
                    ],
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
            ? mb_substr(trim(strip_tags($gallery->description)), 0, 160)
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
            'robots' => self::DEFAULT_ROBOTS,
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
                    'inLanguage' => 'bn-BD',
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
    public function forSimplePage(string $title, string $description, string $path, ?string $robots = null): array
    {
        $siteName = $this->siteName();
        $siteUrl = rtrim(url('/'), '/');
        $canonical = $siteUrl.'/'.ltrim($path, '/');

        return [
            'title' => "{$title} | {$siteName}",
            'description' => $description,
            'canonical' => $canonical,
            'robots' => $robots ?? self::DEFAULT_ROBOTS,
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
        $settings = $this->settings();
        $sameAs = [];
        foreach (['fb_url', 'youtube_url', 'x_url', 'linkedin_url', 'google_news_url'] as $key) {
            $val = trim((string) ($settings[$key] ?? ''));
            if ($val !== '' && filter_var($val, FILTER_VALIDATE_URL)) {
                $sameAs[] = $val;
            }
        }

        $org = [
            '@context' => 'https://schema.org',
            '@type' => 'NewsMediaOrganization',
            '@id' => "{$siteUrl}/#organization",
            'name' => $siteName,
            'alternateName' => trim((string) ($settings['site_name_en'] ?? 'Bangla Mail')),
            'url' => "{$siteUrl}/",
            'logo' => [
                '@type' => 'ImageObject',
                'url' => $this->publisherLogoUrl($siteUrl),
            ],
            'sameAs' => $sameAs,
            'publishingPrinciples' => trim((string) ($settings['seo_publishing_principles_url'] ?? '')) ?: url('/page/privacy-policy'),
            'masthead' => trim((string) ($settings['seo_masthead_url'] ?? '')) ?: url('/page/team'),
        ];

        $phone = trim((string) ($settings['office_phone'] ?? ''));
        $email = trim((string) ($settings['office_email'] ?? ''));
        if ($phone !== '' || $email !== '') {
            $org['contactPoint'] = array_filter([
                '@type' => 'ContactPoint',
                'contactType' => 'editorial',
                'telephone' => $phone !== '' ? $phone : null,
                'email' => $email !== '' ? $email : null,
                'areaServed' => 'BD',
                'availableLanguage' => ['Bengali', 'English'],
            ]);
        }

        $address = trim((string) ($settings['office_address_bn'] ?? ''));
        if ($address !== '') {
            $org['address'] = [
                '@type' => 'PostalAddress',
                'streetAddress' => $address,
                'addressLocality' => 'Dhaka',
                'addressCountry' => 'BD',
            ];
        }

        return $org;
    }

    /**
     * Extracts visible <details><summary>...</summary>...</details> accordions into valid FAQPage JSON-LD.
     *
     * @return array<string, mixed>|null
     */
    private function extractFaqSchema(string $html): ?array
    {
        if (! str_contains(strtolower($html), '<details')) {
            return null;
        }

        if (! preg_match_all('/<details\b[^>]*>.*?<summary\b[^>]*>(.*?)<\/summary>(.*?)<\/details>/is', $html, $matches, PREG_SET_ORDER)) {
            return null;
        }

        $entities = [];
        foreach ($matches as $m) {
            $q = trim(preg_replace('/\s+/u', ' ', strip_tags($m[1])) ?? '');
            $a = trim(preg_replace('/\s+/u', ' ', strip_tags($m[2])) ?? '');
            if ($q !== '' && $a !== '') {
                $entities[] = [
                    '@type' => 'Question',
                    'name' => $q,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $a,
                    ],
                ];
            }
        }

        if ($entities === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }
}
