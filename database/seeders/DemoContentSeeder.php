<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticleViewDaily;
use App\Models\Category;
use App\Models\District;
use App\Models\Media;
use App\Models\Tag;
use App\Models\User;
use App\Models\Video;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('role', 'super_admin')->first();
        $editor = User::query()->where('role', 'editor')->first() ?? $admin;
        $reporter = User::query()->where('role', 'reporter')->first() ?? $admin;

        // 1. Generate 8 local demo 16:9 images via GD inside storage/app/public/media/demo/
        $mediaItems = $this->seedDemoMedia($admin?->id);

        // 2. Seed 10 tags (8 trending)
        $tagDefs = [
            ['নির্বাচন', 'election', true, 1],
            ['সালতামামি', 'saltamami', true, 2],
            ['শীত', 'winter', true, 3],
            ['ডেঙ্গু', 'dengue', true, 4],
            ['বাজেট', 'budget', true, 5],
            ['ক্রিকেট', 'cricket-news', true, 6],
            ['বাংলাদেশ', 'bangladesh', true, 7],
            ['রাজধানী', 'dhaka-city', true, 8],
            ['প্রযুক্তি', 'technology-news', false, 0],
            ['শিক্ষা', 'education-news', false, 0],
        ];

        $tags = [];
        foreach ($tagDefs as [$nameBn, $slug, $trending, $order]) {
            $tags[] = Tag::updateOrCreate(
                ['slug' => $slug],
                [
                    'name_bn' => $nameBn,
                    'is_trending' => $trending,
                    'trending_order' => $order,
                ],
            );
        }

        // 3. Seed 6 YouTube multimedia videos
        $videoCat = Category::query()->where('slug', 'national')->first();
        $videoDefs = [
            ['রাজধানীতে শীতের তীব্রতা ও জনজীবন', 'dQw4w9WgXcQ', true],
            ['পদ্মা সেতুর পর দেশের নতুন যোগাযোগ মাইলফলক', '9bZkp7q19f0', true],
            ['মিরপুরে বাংলাদেশ দলের অনুশীলন পর্ব', 'kJQP7kiw5Fk', true],
            ['২০২৬ সালের অর্থনৈতিক সম্ভাবনার বিশ্লেষণ', '3JZ_D3ELwOQ', false],
            ['তরুণ উদ্যোক্তাদের নতুন স্টার্টআপ উদ্যোগ', 'L_jWHffIx5E', false],
            ['কক্সবাজার পর্যটন মৌসুমের চিত্র', 'fJ9rUzIMcZQ', false],
        ];

        foreach ($videoDefs as $i => [$title, $youtubeId, $featured]) {
            Video::updateOrCreate(
                ['youtube_id' => $youtubeId],
                [
                    'title' => $title,
                    'category_id' => $videoCat?->id,
                    'is_featured' => $featured,
                    'status' => 'published',
                    'published_at' => now()->subHours(($i + 1) * 4),
                ],
            );
        }

        // 4. Load categories & districts lookup
        $cats = Category::query()->get()->keyBy('slug');
        $districts = District::query()->get()->keyBy('slug');

        // 36 published + 2 draft + 1 scheduled = 39 articles
        $articlesData = [
            // Leads 1..8
            ['national', null, 'dhaka', 'সর্বশেষ ঘোষণা', 'দেশজুড়ে অবকাঠামো উন্নয়নে নতুন পাঁচ বছর মেয়াদি পরিকল্পনা অনুমোদন', 1, true, true, 'সালতামামি ২০২৬'],
            ['politics', null, 'dhaka', 'রাজনীতি', 'আগামী জাতীয় নির্বাচনকে সামনে রেখে রাজনৈতিক দলগুলোর সংলাপ শুরু', 2, true, false, null],
            ['economy', null, 'dhaka', 'অর্থনীতি', 'রেমিট্যান্স প্রবাহে রেকর্ড প্রবৃদ্ধি, বৈদেশিক মুদ্রার রিজার্ভে স্বস্তি', 3, true, true, 'সালতামামি ২০২৬'],
            ['international', null, null, 'আন্তর্জাতিক', 'বৈশ্বিক জ্বালানি বাজারে বড় পরিবর্তন, কমতে শুরু করেছে অপরিশোধিত তেলের দাম', 4, true, false, null],
            ['sports', 'cricket', 'dhaka', 'ক্রিকেট', 'মিরপুরে দাপুটে জয়ে সিরিজ নিশ্চিত করল বাংলাদেশ ক্রিকেট দল', 5, true, false, null],
            ['country', null, 'chattogram', 'বন্দর সংবাদ', 'চট্টগ্রাম বন্দরে নতুন কনটেইনার টার্মিনাল চালু, পণ্য খালাসে গতি', 6, true, false, null],
            ['tech', null, 'dhaka', 'তথ্য-প্রযুক্তি', 'বাংলা ভাষার আধুনিক কৃত্রিম বুদ্ধিমত্তা মডেল উন্মোচন করলেন দেশীয় গবেষকরা', 7, true, true, 'সালতামামি ২০২৬'],
            ['entertainment', null, 'dhaka', 'ঢালিউড', 'নতুন বছরে মুক্তি পাচ্ছে একঝাঁক আলোচিত বাংলা চলচ্চিত্র', 8, true, false, null],

            // National (extra for asymmetric_grid 9)
            ['national', null, 'dhaka', null, 'রাজধানীর যানজট নিরসনে মেট্রোরেলের নতুন সময়সূচি কার্যকর', null, false, false, null],
            ['national', null, 'dhaka', null, 'সরকারি হাসপাতালে ডিজিটাল টিকিটিং ও অনলাইন সিরিয়াল চালু', null, false, false, null],
            ['national', null, 'sylhet', null, 'শীতকালীন সবজির বাম্পার ফলনে বাজারে স্বস্তি ফিরতে শুরু করেছে', null, false, false, null],
            ['national', null, 'dhaka', null, 'নদী দখল ও দূষণ রোধে সমন্বিত টাস্কফোর্সের অভিযান শুরু', null, false, false, null],
            ['national', null, 'rajshahi', null, 'রেলওয়ে যাত্রীসেবা বাড়াতে নতুন আধুনিক কোচ যুক্ত হচ্ছে', null, false, true, 'সালতামামি ২০২৬'],
            ['national', null, 'dhaka', null, 'ডেঙ্গু নিয়ন্ত্রণে সিটি কর্পোরেশনের বিশেষ সচেতনতা সপ্তাহ', null, false, false, null],
            ['national', null, 'khulna', null, 'উপকূলীয় অঞ্চলে নিরাপদ পানীয় জল প্রকল্পে নতুন অর্থায়ন', null, false, false, null],
            ['national', null, 'dhaka', null, 'পাসপোর্ট সেবায় ই-গেট ব্যবহারের সংখ্যা ছাড়াল দশ লাখ', null, false, false, null],

            // Politics
            ['politics', null, 'dhaka', null, 'সংসদীয় কমিটির বৈঠকে নতুন সংস্কার প্রস্তাব নিয়ে আলোচনা', null, false, false, null],
            ['politics', null, 'dhaka', null, 'স্থানীয় সরকার নির্বাচনে অংশ নিতে তরুণদের আগ্রহ বাড়ছে', null, false, false, null],
            ['politics', null, 'barishal', null, 'বরিশালে বিভাগীয় সমাবেশে নেতাকর্মীদের ব্যাপক উপস্থিতি', null, false, false, null],

            // Country (districts populated for /country-map)
            ['country', null, 'coxs-bazar', null, 'কক্সবাজার সমুদ্রসৈকতে শীতকালীন পর্যটকের উপচে পড়া ভিড়', null, false, false, null],
            ['country', null, 'sylhet', null, 'সিলেটের চা বাগানগুলোতে নতুন মৌসুমের প্রস্তুতি চলছে', null, false, true, 'সালতামামি ২০২৬'],
            ['country', null, 'rajshahi', null, 'রাজশাহীতে আমবাগানের পরিচর্যায় ব্যস্ত সময় পার করছেন চাষিরা', null, false, false, null],
            ['country', null, 'khulna', null, 'সুন্দরবনে ইকো-ট্যুরিজম বাড়াতে নতুন নির্দেশনা জারি', null, false, false, null],
            ['country', null, 'rangpur', null, 'রংপুরে তীব্র শীতে অসহায় মানুষের মাঝে শীতবস্ত্র বিতরণ', null, false, false, null],
            ['country', null, 'mymensingh', null, 'ময়মনসিংহে কৃষি গবেষণায় নতুন উচ্চফলনশীল ধানের জাত উদ্ভাবন', null, false, false, null],

            // Entertainment
            ['entertainment', null, 'dhaka', null, 'ওটিটি প্ল্যাটফর্মে বাড়ছে মৌলিক বাংলা ওয়েব সিরিজের জনপ্রিয়তা', null, false, false, null],
            ['entertainment', null, 'dhaka', null, 'আন্তর্জাতিক চলচ্চিত্র উৎসবে প্রশংসিত হলো বাংলাদেশি স্বল্পদৈর্ঘ্য ছবি', null, false, false, null],
            ['entertainment', null, 'dhaka', null, 'নতুন গানে ফিরলেন জনপ্রিয় সংগীতশিল্পী', null, false, false, null],
            ['entertainment', null, 'dhaka', null, 'বইমেলা উপলক্ষে নতুন নাটক মঞ্চস্থ করছে নাট্যদলগুলো', null, false, false, null],

            // International
            ['international', null, null, null, 'জলবায়ু সম্মেলনে নবায়নযোগ্য জ্বালানিতে বিনিয়োগ বৃদ্ধির অঙ্গীকার', null, false, true, 'সালতামামি ২০২৬'],
            ['international', null, null, null, 'এশিয়ার প্রযুক্তি খাতে যৌথ গবেষণায় নতুন চুক্তি স্বাক্ষর', null, false, false, null],
            ['international', null, null, null, 'মহাকাশ গবেষণায় নতুন মাইলফলক স্পর্শ করল বিজ্ঞানীদের দল', null, false, true, 'সালতামামি ২০২৬'],

            // Sports
            ['sports', 'football', 'dhaka', null, 'সাফ চ্যাম্পিয়নশিপের প্রস্তুতিতে দারুণ ছন্দে বাংলাদেশ ফুটবল দল', null, false, false, null],
            ['sports', 'cricket', 'chattogram', null, 'বিপিএলের নতুন আসরে তরুণ পেসারদের চমক', null, false, false, null],
            ['sports', 'tennis', null, null, 'গ্র্যান্ড স্ল্যাম টুর্নামেন্টে অঘটন ঘটালেন উদীয়মান তারকা', null, false, false, null],

            // Economy, Tech, Islam, Lifestyle, Education
            ['economy', null, 'dhaka', null, 'ক্ষুদ্র ও মাঝারি উদ্যোক্তাদের জন্য সহজ শর্তে ঋণ কর্মসূচি', null, false, true, 'সালতামামি ২০২৬'],
            ['tech', null, 'dhaka', null, 'সাইবার নিরাপত্তা জোরদারে ব্যাংকগুলোর নতুন নির্দেশিকা', null, false, false, null],
            ['islam', null, 'dhaka', null, 'ইসলামের আলোকে সামাজিক সম্প্রীতি ও মানবিক মূল্যবোধ', null, false, false, null],
            ['lifestyle', null, 'dhaka', null, 'শীতকালে ত্বকের যত্ন ও সুস্থ থাকার সহজ ঘরোয়া উপায়', null, false, false, null],
            ['education', null, 'dhaka', null, 'বিশ্ববিদ্যালয়গুলোতে গবেষণা ও উদ্ভাবন তহবিল দ্বিগুণ করার উদ্যোগ', null, false, false, null],
        ];

        $authors = array_values(array_filter([$admin, $editor, $reporter]));
        $bodyTemplate = '<p>দেশের সামগ্রিক উন্নয়ন ও নাগরিক সেবা নিশ্চিত করতে সংশ্লিষ্ট দপ্তরগুলো নতুন উদ্যোগ গ্রহণ করেছে। কর্মকর্তারা জানিয়েছেন, পরিকল্পিতভাবে প্রকল্পগুলো বাস্তবায়ন করা হলে আগামী কয়েক মাসের মধ্যে সাধারণ মানুষ সরাসরি সুফল পাবেন।</p>'
            .'<p>বিশেষজ্ঞরা মনে করেন, স্বচ্ছতা ও জবাবদিহিতা নিশ্চিত করা গেলে এ ধরনের পদক্ষেপ দীর্ঘমেয়াদে ইতিবাচক প্রভাব ফেলবে। ইতোমধ্যে মাঠপর্যায়ে সমন্বয় কাজ শুরু হয়েছে বলেও জানা গেছে।</p>'
            .'<blockquote>সময়মতো বাস্তবায়ন ও নিয়মিত তদারকিই যেকোনো জাতীয় প্রকল্পের সাফল্যের মূল চাবিকাঠি।</blockquote>'
            .'<p>পরবর্তী অগ্রগতি সম্পর্কে সংশ্লিষ্ট কর্তৃপক্ষ নিয়মিত ব্রিফিংয়ের মাধ্যমে জনগণকে অবহিত করবে বলে জানানো হয়েছে।</p>';

        $createdPublishedIds = [];
        foreach ($articlesData as $index => [$catSlug, $subSlug, $distSlug, $kicker, $title, $leadPos, $isBreaking, $isSpecial, $specialGroup]) {
            $category = $cats->get($catSlug);
            if (! $category) {
                continue;
            }

            $subcategory = $subSlug ? $cats->get($subSlug) : null;
            $district = $distSlug ? $districts->get($distSlug) : null;
            $media = $mediaItems[$index % count($mediaItems)];
            $author = $authors[$index % count($authors)];
            $publishedAt = now()->subMinutes(($index + 1) * 35);

            $article = Article::updateOrCreate(
                ['title' => $title],
                [
                    'category_id' => $category->id,
                    'subcategory_id' => $subcategory?->id,
                    'author_id' => $author?->id,
                    'district_id' => $district?->id,
                    'featured_image_id' => $media->id,
                    'kicker' => $kicker,
                    'slug' => Str::limit(Str::slug($title), 280, '') ?: "news-{$index}",
                    'excerpt' => "সংক্ষিপ্ত সারসংক্ষেপ: {$title}। বিস্তারিত জানতে পুরো প্রতিবেদন পড়ুন।",
                    'body_html' => $bodyTemplate,
                    'image_caption' => "প্রতীকী ছবি: {$category->name_bn} ডেস্ক",
                    'reporter_name' => $author?->designation_bn ?: 'জ্যেষ্ঠ প্রতিবেদক',
                    'reporter_initials' => 'বিএম/ডেস্ক',
                    'status' => 'published',
                    'is_lead' => $leadPos !== null,
                    'lead_position' => $leadPos,
                    'is_breaking' => $isBreaking,
                    'is_special' => $isSpecial,
                    'special_group' => $specialGroup,
                    'published_at' => $publishedAt,
                ],
            );

            $tagIds = collect($tags)
                ->slice($index % (count($tags) - 2), 2)
                ->pluck('id')
                ->all();
            $article->tags()->sync($tagIds);

            // Seed 7 days of article_views_daily rows
            $totalViews = 0;
            for ($d = 0; $d < 7; $d++) {
                $viewDate = now()->subDays($d)->toDateString();
                $views = 80 + (($index * 97 + $d * 131) % 1400) + ($leadPos !== null ? 600 : 0);
                ArticleViewDaily::updateOrCreate(
                    [
                        'article_id' => $article->id,
                        'view_date' => $viewDate,
                    ],
                    ['views' => $views],
                );
                $totalViews += $views;
            }
            $article->updateQuietly(['view_count' => $totalViews]);
            $createdPublishedIds[] = $article->id;
        }

        // Seed 2 draft articles and 1 scheduled article
        if ($national = $cats->get('national')) {
            Article::updateOrCreate(
                ['title' => '[খসড়া] নতুন বছরে ডিজিটাল সেবায় আসছে বড় পরিবর্তন'],
                [
                    'category_id' => $national->id,
                    'author_id' => $reporter?->id,
                    'featured_image_id' => $mediaItems[0]->id,
                    'slug' => 'draft-digital-service-changes',
                    'excerpt' => 'খসড়া প্রতিবেদন।',
                    'body_html' => $bodyTemplate,
                    'status' => 'draft',
                ],
            );
            Article::updateOrCreate(
                ['title' => '[খসড়া] শহরের বর্জ্য ব্যবস্থাপনায় আধুনিক রিসাইক্লিং উদ্যোগ'],
                [
                    'category_id' => $national->id,
                    'author_id' => $reporter?->id,
                    'featured_image_id' => $mediaItems[1]->id,
                    'slug' => 'draft-waste-recycling',
                    'excerpt' => 'খসড়া প্রতিবেদন।',
                    'body_html' => $bodyTemplate,
                    'status' => 'draft',
                ],
            );
            Article::updateOrCreate(
                ['title' => '[শিডিউলড] আগামীকাল সকালে প্রকাশের জন্য নির্ধারিত বিশেষ প্রতিবেদন'],
                [
                    'category_id' => $national->id,
                    'author_id' => $editor?->id,
                    'featured_image_id' => $mediaItems[2]->id,
                    'slug' => 'scheduled-special-report',
                    'excerpt' => 'শিডিউলড প্রতিবেদন।',
                    'body_html' => $bodyTemplate,
                    'status' => 'scheduled',
                    'published_at' => now()->addDay(),
                ],
            );
        }
    }

    /**
     * @return list<Media>
     */
    private function seedDemoMedia(?int $uploadedBy): array
    {
        $palettes = [
            [[35, 39, 47], [211, 28, 35], 'National Desk'],
            [[24, 58, 90], [234, 179, 8], 'Politics & Policy'],
            [[20, 83, 45], [34, 197, 94], 'Economy & Trade'],
            [[88, 28, 135], [244, 63, 94], 'Culture & Media'],
            [[15, 76, 92], [251, 146, 60], 'Country Report'],
            [[127, 29, 29], [254, 202, 202], 'Sports Arena'],
            [[30, 41, 59], [56, 189, 248], 'Technology Hub'],
            [[63, 46, 33], [245, 158, 11], 'Editorial Special'],
        ];

        $disk = Storage::disk('public');
        $disk->makeDirectory('media/demo');

        $items = [];
        foreach ($palettes as $idx => [$bgRgb, $accentRgb, $label]) {
            $num = $idx + 1;
            $relPath = "media/demo/demo-{$num}.jpg";
            $fullPath = $disk->path($relPath);

            if (! file_exists($fullPath) && function_exists('imagecreatetruecolor')) {
                $img = imagecreatetruecolor(1200, 675);
                $bg = imagecolorallocate($img, $bgRgb[0], $bgRgb[1], $bgRgb[2]);
                $accent = imagecolorallocate($img, $accentRgb[0], $accentRgb[1], $accentRgb[2]);
                $white = imagecolorallocate($img, 255, 255, 255);
                $soft = imagecolorallocate($img, min(255, $bgRgb[0] + 24), min(255, $bgRgb[1] + 24), min(255, $bgRgb[2] + 24));

                imagefilledrectangle($img, 0, 0, 1200, 675, $bg);
                imagefilledrectangle($img, 0, 0, 1200, 14, $accent);
                imagefilledrectangle($img, 80, 420, 420, 430, $accent);
                imagefilledellipse($img, 1020, 190, 260, 260, $soft);
                imagestring($img, 5, 80, 380, 'BANGLA MAIL DEMO - '.strtoupper($label), $white);
                imagejpeg($img, $fullPath, 84);
                imagedestroy($img);
            }

            $size = file_exists($fullPath) ? (int) filesize($fullPath) : 0;
            $items[] = Media::updateOrCreate(
                ['path' => $relPath],
                [
                    'disk' => 'public',
                    'original_name' => "demo-{$num}.jpg",
                    'mime_type' => 'image/jpeg',
                    'size_bytes' => $size,
                    'width' => 1200,
                    'height' => 675,
                    'alt_text' => "বাংলা মেইল ডেমো ছবি {$num}",
                    'caption' => "প্রতীকী ছবি: {$label}",
                    'uploaded_by' => $uploadedBy,
                ],
            );
        }

        return $items;
    }
}
