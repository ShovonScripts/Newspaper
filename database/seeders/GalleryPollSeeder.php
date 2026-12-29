<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Media;
use App\Models\PhotoGallery;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Database\Seeder;

class GalleryPollSeeder extends Seeder
{
    public function run(): void
    {
        $mediaItems = Media::query()->orderBy('id')->get();
        $editor = User::query()->where('role', 'editor')->first()
            ?? User::query()->where('role', 'super_admin')->first();
        $cats = Category::query()->get()->keyBy('slug');

        // 1. Seed 4 published Bangla Photo Galleries (idempotent by slug)
        if ($mediaItems->isNotEmpty()) {
            $galleryDefs = [
                [
                    'slug' => 'winter-morning-dhaka',
                    'title' => 'শীতের কুয়াশায় ঢাকার সকাল ও জনজীবন',
                    'description' => 'কুয়াশাচ্ছন্ন রাজধানীতে ভোরের কর্মচাঞ্চল্য, শীতের পোশাক ও চায়ের দোকানের আড্ডার খণ্ডচিত্র।',
                    'category' => 'country',
                    'photographer' => 'নিজস্ব আলোকচিত্রী',
                    'is_featured' => true,
                    'hours_ago' => 3,
                    'captions' => [
                        'ভোরে কুয়াশার চাদরে ঢাকা রাজধানী ও যানবাহনের ধীরগতি।',
                        'শীত নিবারণে পথচারী ও শ্রমজীবী মানুষের ব্যস্ত সকাল।',
                        'সকালের মিষ্টি রোদে বসে উষ্ণ চা পানের দৃশ্য।',
                        'শীতকালীন সবজি নিয়ে বাজারে বিক্রেতাদের হাঁকডাক।',
                    ],
                ],
                [
                    'slug' => 'coxs-bazar-tourism-season',
                    'title' => 'কক্সবাজার সমুদ্রসৈকতে পর্যটকের উপচে পড়া ভিড়',
                    'description' => 'শীতকালীন ছুটিতে বিশ্বের দীর্ঘতম সমুদ্রসৈকতে দেশি-বিদেশি পর্যটকদের আনন্দঘন মুহূর্ত।',
                    'category' => 'country',
                    'photographer' => 'কক্সবাজার প্রতিনিধি',
                    'is_featured' => true,
                    'hours_ago' => 9,
                    'captions' => [
                        'লাবণী পয়েন্টে সূর্যাস্ত উপভোগ করছেন পর্যটকেরা।',
                        'নীল জলরাশিতে পরিবারের সাথে আনন্দঘন সময়।',
                        'সৈকতের পাড়ে রঙিন ছাতা ও স্থানীয় দোকানপাটের ভিড়।',
                    ],
                ],
                [
                    'slug' => 'mirpur-cricket-series-moments',
                    'title' => 'মিরপুরে দাপুটে জয়ের স্মরণীয় মুহূর্তগুলো',
                    'description' => 'হোম অব ক্রিকেট মিরপুরে দর্শকদের উচ্ছ্বাস ও বাংলাদেশের দুর্দান্ত পারফরম্যান্সের স্থিরচিত্র।',
                    'category' => 'sports',
                    'photographer' => 'ক্রীড়া আলোকচিত্রী',
                    'is_featured' => false,
                    'hours_ago' => 18,
                    'captions' => [
                        'উইকেট পাওয়ার পর টাইগার বোলারদের উল্লাস।',
                        'গ্যালারিতে লাল-সবুজ পতাকা হাতে দর্শকদের উন্মাদনা।',
                        'ম্যাচ শেষে দলের খেলোয়াড়দের অভিবাদন বিনিময়।',
                        'সংবাদ সম্মেলনে অধিনায়কের জয়োত্তর প্রতিক্রিয়া।',
                    ],
                ],
                [
                    'slug' => 'dhaka-metro-modern-commute',
                    'title' => 'মেট্রোরেলে রাজধানীর আধুনিক যাতায়াতের চিত্র',
                    'description' => 'সময় সাশ্রয়ী ও নিরাপদ মেট্রোরেল সেবায় ঢাকা শহরের বদলে যাওয়া নাগরিক অভিজ্ঞতা।',
                    'category' => 'national',
                    'photographer' => 'নিজস্ব আলোকচিত্রী',
                    'is_featured' => false,
                    'hours_ago' => 30,
                    'captions' => [
                        'স্টেশনে সুশৃঙ্খল সারিতে অপেক্ষমাণ যাত্রীরা।',
                        'দ্রুতগতির মেট্রো ট্রেনে অফিসগামী মানুষের স্বস্তি।',
                        'সন্ধ্যার আলোয় মেট্রো স্টেশনের আধুনিক স্থাপত্য।',
                    ],
                ],
                [
                    'slug' => 'sylhet-tea-garden-mist',
                    'title' => 'কুয়াশাঘেরা সিলেটের চা বাগানে সবুজের মায়া',
                    'description' => 'ভোরের আলোয় সিলেটের বিস্তীর্ণ চা বাগান, শ্রমিকদের কর্মযজ্ঞ ও প্রকৃতির অপূর্ব রূপ।',
                    'category' => 'country',
                    'photographer' => 'সিলেট প্রতিনিধি',
                    'is_featured' => false,
                    'hours_ago' => 42,
                    'captions' => [
                        'সবুজ চা বাগানের ওপর ভেসে থাকা ভোরের কুয়াশা।',
                        'নতুন পাতা তোলায় ব্যস্ত চা শ্রমিকদের সকাল।',
                        'টিলার বাঁকে বাঁকে ছড়িয়ে থাকা প্রকৃতির সৌন্দর্য।',
                    ],
                ],
            ];

            $totalMedia = $mediaItems->count();
            foreach ($galleryDefs as $gIdx => $def) {
                $coverMedia = $mediaItems[$gIdx % $totalMedia];

                $gallery = PhotoGallery::updateOrCreate(
                    ['slug' => $def['slug']],
                    [
                        'title' => $def['title'],
                        'description' => $def['description'],
                        'category_id' => $cats->get($def['category'])?->id,
                        'cover_media_id' => $coverMedia->id,
                        'photographer_name' => $def['photographer'],
                        'author_id' => $editor?->id,
                        'status' => 'published',
                        'is_featured' => $def['is_featured'],
                        'published_at' => now('UTC')->subHours($def['hours_ago']),
                        'view_count' => 120 + ($gIdx * 85),
                    ],
                );

                // Rebuild gallery items cleanly to stay idempotent.
                $gallery->items()->delete();
                foreach ($def['captions'] as $i => $caption) {
                    $media = $mediaItems[($gIdx + $i) % $totalMedia];
                    $gallery->items()->create([
                        'media_id' => $media->id,
                        'caption' => $caption,
                        'credit' => $def['photographer'],
                        'sort_order' => $i,
                    ]);
                }
            }
        }

        // 2. Seed 3 Bangla Polls (1 featured open, 1 secondary open, 1 closed past poll)
        $pollDefs = [
            [
                'question' => 'রাজধানীর যানজট নিরসনে মেট্রোরেলের সময়সূচি ও রুট আরও বাড়ানো উচিত বলে মনে করেন কি?',
                'description' => 'আপনার মতামত দিয়ে জনমত জরিপে অংশ নিন।',
                'is_active' => true,
                'is_featured' => true,
                'ends_at' => now('UTC')->addDays(7),
                'options' => [
                    ['হ্যাঁ', 342],
                    ['না', 48],
                    ['মন্তব্য নেই', 29],
                ],
            ],
            [
                'question' => 'আগামী মৌসুমে ঘরোয়া ক্রিকেটে ডিআরএস প্রযুক্তি সব ম্যাচে বাধ্যতামূলক করা উচিত কি?',
                'description' => 'ক্রীড়াপ্রেমী পাঠকদের মতামত জানতে এই জরিপ।',
                'is_active' => true,
                'is_featured' => false,
                'ends_at' => now('UTC')->addDays(10),
                'options' => [
                    ['অবশ্যই উচিত', 184],
                    ['প্রয়োজন নেই', 22],
                    ['ধাপে ধাপে চালু হোক', 64],
                ],
            ],
            [
                'question' => 'শীতকালীন পর্যটনে কক্সবাজার ও সিলেটের হোটেল ভাড়া কি যৌক্তিক ছিল?',
                'description' => 'এই জরিপের ভোটগ্রহণ সমাপ্ত হয়েছে।',
                'is_active' => true,
                'is_featured' => false,
                'ends_at' => now('UTC')->subDays(2),
                'options' => [
                    ['হ্যাঁ, যৌক্তিক ছিল', 76],
                    ['না, অনেক বেশি ছিল', 298],
                    ['মন্তব্য নেই', 41],
                ],
            ],
        ];

        foreach ($pollDefs as $def) {
            $totalVotes = array_sum(array_column($def['options'], 1));
            $poll = Poll::updateOrCreate(
                ['question' => $def['question']],
                [
                    'description' => $def['description'],
                    'is_active' => $def['is_active'],
                    'is_featured' => $def['is_featured'],
                    'ends_at' => $def['ends_at'],
                    'total_votes' => $totalVotes,
                    'created_by' => $editor?->id,
                ],
            );

            if ($poll->options()->count() === 0) {
                foreach ($def['options'] as $idx => [$label, $votes]) {
                    $poll->options()->create([
                        'label_bn' => $label,
                        'sort_order' => $idx,
                        'votes_count' => $votes,
                    ]);
                }
            }
        }
    }
}
