<?php

namespace App\Services;

use App\Models\Article;
use App\Support\BanglaHelper;

/**
 * Transparent 10-point Bangla News SEO Analyzer (0-100 score).
 * Evaluates on-page editorial quality, Google Discover readiness,
 * and technical metadata without external dependencies.
 */
class SeoAnalyzerService
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{score: int, grade: string, grade_bn: string, word_count: int, checks: array<int, array{key: string, label: string, status: string, hint: string, points: int, max_points: int}>}
     */
    public function analyze(array $data): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        $metaTitle = trim((string) ($data['meta_title'] ?? '')) ?: $title;
        $excerpt = trim((string) ($data['excerpt'] ?? ''));
        $metaDescription = trim((string) ($data['meta_description'] ?? '')) ?: $excerpt;
        $bodyHtml = (string) ($data['body_html'] ?? '');
        $focusKeyword = trim((string) ($data['focus_keyword'] ?? ''));
        $hasFeaturedImage = ! empty($data['featured_image_id']) || ! empty($data['has_featured_image']);
        $imageCaption = trim((string) ($data['image_caption'] ?? ''));
        $tagCount = (int) ($data['tag_count'] ?? 0);

        $plainText = trim(preg_replace('/\s+/u', ' ', strip_tags($bodyHtml)) ?? '');
        $words = $plainText === '' ? [] : array_filter(preg_split('/\s+/u', $plainText) ?: [], fn ($w) => $w !== '');
        $wordCount = count($words);

        $firstParagraph = '';
        if (preg_match('/<p\b[^>]*>(.*?)<\/p>/is', $bodyHtml, $m)) {
            $firstParagraph = trim(strip_tags($m[1]));
        } else {
            $firstParagraph = mb_substr($plainText, 0, 260);
        }

        $titleLen = mb_strlen($metaTitle);
        $descLen = mb_strlen($metaDescription);
        $hasSubheadings = (bool) preg_match('/<h[2-4]\b/i', $bodyHtml);
        $hasInternalLinks = (bool) preg_match('/<a\b[^>]*href\s*=\s*["\']\/[^"\']+["\']/i', $bodyHtml);

        $kwLower = mb_strtolower($focusKeyword, 'UTF-8');
        $kwInTitle = $focusKeyword !== '' && str_contains(mb_strtolower($metaTitle, 'UTF-8'), $kwLower);
        $kwInDesc = $focusKeyword !== '' && str_contains(mb_strtolower($metaDescription, 'UTF-8'), $kwLower);
        $kwInIntro = $focusKeyword !== '' && str_contains(mb_strtolower($firstParagraph, 'UTF-8'), $kwLower);

        $checks = [];

        // 1. Focus keyword defined (10 pts)
        $checks[] = [
            'key' => 'focus_keyword',
            'label' => 'ফোকাস কিওয়ার্ড নির্ধারণ',
            'status' => $focusKeyword !== '' ? 'pass' : 'fail',
            'points' => $focusKeyword !== '' ? 10 : 0,
            'max_points' => 10,
            'hint' => $focusKeyword !== ''
                ? "নির্বাচিত কিওয়ার্ড: “{$focusKeyword}”"
                : 'গুগল র‍্যাংকিং ফোকাস ঠিক করতে একটি প্রধান বাংলা কিওয়ার্ড লিখুন।',
        ];

        // 2. Focus keyword in title (10 pts)
        $checks[] = [
            'key' => 'kw_title',
            'label' => 'শিরোনামে ফোকাস কিওয়ার্ড',
            'status' => $focusKeyword === '' ? 'warn' : ($kwInTitle ? 'pass' : 'fail'),
            'points' => $kwInTitle ? 10 : 0,
            'max_points' => 10,
            'hint' => $kwInTitle
                ? 'শিরোনাম বা SEO টাইটেলে ফোকাস কিওয়ার্ড পাওয়া গেছে।'
                : 'শিরোনাম বা Meta Title-এর শুরুতে ফোকাস কিওয়ার্ডটি রাখুন।',
        ];

        // 3. Title length proxy (12 pts)
        $titleStatus = ($titleLen >= 30 && $titleLen <= 70) ? 'pass' : (($titleLen >= 18 && $titleLen <= 95) ? 'warn' : 'fail');
        $checks[] = [
            'key' => 'title_length',
            'label' => 'SEO শিরোনামের দৈর্ঘ্য (৩০–৭০ অক্ষর)',
            'status' => $titleStatus,
            'points' => $titleStatus === 'pass' ? 12 : ($titleStatus === 'warn' ? 6 : 0),
            'max_points' => 12,
            'hint' => 'বর্তমান দৈর্ঘ্য: '.BanglaHelper::toBnDigits($titleLen).' অক্ষর। গুগল সার্চে সম্পূর্ণ দেখাতে ৩০–৭০ অক্ষর আদর্শ।',
        ];

        // 4. Meta description / excerpt quality (12 pts)
        $descStatus = ($descLen >= 70 && $descLen <= 165) ? 'pass' : (($descLen >= 35 && $descLen <= 240) ? 'warn' : 'fail');
        $descPts = $descStatus === 'pass' ? 10 : ($descStatus === 'warn' ? 5 : 0);
        if ($kwInDesc) {
            $descPts += 2;
        }
        $checks[] = [
            'key' => 'meta_description',
            'label' => 'মেটা বিবরণ ও সারসংক্ষেপ (৭০–১৬৫ অক্ষর)',
            'status' => $descStatus,
            'points' => min(12, $descPts),
            'max_points' => 12,
            'hint' => 'বর্তমান দৈর্ঘ্য: '.BanglaHelper::toBnDigits($descLen).' অক্ষর। '.($kwInDesc ? 'বিবরণে কিওয়ার্ড রয়েছে।' : 'আকর্ষণীয় সারাংশ ও ফোকাস কিওয়ার্ড যোগ করুন।'),
        ];

        // 5. Article depth / word count (14 pts)
        $wordStatus = $wordCount >= 220 ? 'pass' : ($wordCount >= 100 ? 'warn' : 'fail');
        $checks[] = [
            'key' => 'word_count',
            'label' => 'সংবাদের গভীরতা (২২০+ শব্দ)',
            'status' => $wordStatus,
            'points' => $wordStatus === 'pass' ? 14 : ($wordStatus === 'warn' ? 7 : 0),
            'max_points' => 14,
            'hint' => 'মোট '.BanglaHelper::toBnDigits($wordCount).' শব্দ। গুগল নিউজ ও ডিসকভারের জন্য ২২০+ শব্দের পূর্ণাঙ্গ প্রতিবেদন উত্তম।',
        ];

        // 6. Focus keyword in first paragraph (8 pts)
        $checks[] = [
            'key' => 'kw_intro',
            'label' => 'প্রথম অনুচ্ছেদে ফোকাস কিওয়ার্ড',
            'status' => $focusKeyword === '' ? 'warn' : ($kwInIntro ? 'pass' : 'fail'),
            'points' => $kwInIntro ? 8 : 0,
            'max_points' => 8,
            'hint' => $kwInIntro
                ? 'সংবাদের সূচনা অনুচ্ছেদেই মূল বিষয়টি স্পষ্ট হয়েছে।'
                : 'সংবাদের প্রথম অনুচ্ছেদে ফোকাস কিওয়ার্ড উল্লেখ করুন।',
        ];

        // 7. Subheadings H2/H3 structure (8 pts)
        $checks[] = [
            'key' => 'subheadings',
            'label' => 'উপ-শিরোনাম (H2 / H3) বিন্যাস',
            'status' => $hasSubheadings ? 'pass' : ($wordCount < 150 ? 'warn' : 'fail'),
            'points' => $hasSubheadings ? 8 : ($wordCount < 150 ? 4 : 0),
            'max_points' => 8,
            'hint' => $hasSubheadings
                ? 'পাঠযোগ্য উপ-শিরোনাম ব্যবহার করা হয়েছে।'
                : 'দীর্ঘ সংবাদে H2 বা H3 উপ-শিরোনাম ব্যবহার করলে পাঠক ও গুগল উভয়ের জন্য সুবিধা হয়।',
        ];

        // 8. Featured image & caption for Google Discover (12 pts)
        $imgStatus = $hasFeaturedImage && $imageCaption !== ''
            ? 'pass'
            : ($hasFeaturedImage ? 'warn' : 'fail');
        $checks[] = [
            'key' => 'featured_image',
            'label' => 'ফিচার্ড ছবি ও ক্যাপশন (Google Discover)',
            'status' => $imgStatus,
            'points' => $imgStatus === 'pass' ? 12 : ($imgStatus === 'warn' ? 8 : 0),
            'max_points' => 12,
            'hint' => $imgStatus === 'pass'
                ? 'উচ্চ-রেজোলিউশন ফিচার্ড ছবি ও ক্যাপশন যুক্ত আছে।'
                : ($hasFeaturedImage ? 'ছবি যুক্ত আছে — SEO-এর জন্য ছবির ক্যাপশনও লিখুন।' : 'Google Discover ও Facebook শেয়ারের জন্য ফিচার্ড ছবি অবশ্যই যুক্ত করুন।'),
        ];

        // 9. Internal linking (6 pts)
        $checks[] = [
            'key' => 'internal_links',
            'label' => 'অভ্যন্তরীণ লিংক (আরও পড়ুন)',
            'status' => $hasInternalLinks ? 'pass' : 'warn',
            'points' => $hasInternalLinks ? 6 : 0,
            'max_points' => 6,
            'hint' => $hasInternalLinks
                ? 'সংবাদের ভেতরে ইন্টারনাল লিংক যুক্ত করা হয়েছে।'
                : 'এডিটরের “+ আরও পড়ুন” বাটন দিয়ে ১–২টি প্রাসঙ্গিক সংবাদ লিংক করুন।',
        ];

        // 10. Topic tags (8 pts)
        $tagStatus = $tagCount >= 2 ? 'pass' : ($tagCount === 1 ? 'warn' : 'fail');
        $checks[] = [
            'key' => 'tags',
            'label' => 'টপিক ট্যাগ (কমপক্ষে ২টি)',
            'status' => $tagStatus,
            'points' => $tagStatus === 'pass' ? 8 : ($tagStatus === 'warn' ? 4 : 0),
            'max_points' => 8,
            'hint' => 'যুক্ত ট্যাগ: '.BanglaHelper::toBnDigits($tagCount).'টি। প্রাসঙ্গিক ২–৫টি ট্যাগ গুগল নিউজ টপিক ক্লাস্টারে সহায়তা করে।',
        ];

        $score = min(100, array_sum(array_column($checks, 'points')));
        $grade = $score >= 80 ? 'good' : ($score >= 55 ? 'ok' : 'poor');
        $gradeBn = match ($grade) {
            'good' => 'চমৎকার',
            'ok' => 'মোটামুটি',
            default => 'উন্নতি প্রয়োজন',
        };

        return [
            'score' => $score,
            'grade' => $grade,
            'grade_bn' => $gradeBn,
            'word_count' => $wordCount,
            'checks' => $checks,
        ];
    }

    public function scoreArticle(Article $article, ?int $tagCountOverride = null): int
    {
        $tagCount = $tagCountOverride ?? ($article->relationLoaded('tags') ? $article->tags->count() : $article->tags()->count());

        $result = $this->analyze([
            'title' => $article->title,
            'meta_title' => $article->meta_title,
            'excerpt' => $article->excerpt,
            'meta_description' => $article->meta_description,
            'body_html' => $article->body_html,
            'focus_keyword' => $article->focus_keyword,
            'featured_image_id' => $article->featured_image_id,
            'image_caption' => $article->image_caption,
            'tag_count' => $tagCount,
        ]);

        return $result['score'];
    }
}
