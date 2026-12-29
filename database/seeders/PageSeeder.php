<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            [
                'slug' => 'privacy-policy',
                'title_bn' => 'গোপনীয়তা নীতি (Privacy Policy)',
                'body_html' => '<p>বাংলা মেইল পাঠকদের ব্যক্তিগত তথ্যের গোপনীয়তা রক্ষায় প্রতিশ্রুতিবদ্ধ। আমরা শুধুমাত্র সেবার মান উন্নয়ন ও প্রাসঙ্গিক সংবাদ পরিবেশনের লক্ষ্যে প্রয়োজনীয় কারিগরি তথ্য সংরক্ষণ করি।</p><p>কোনো অবস্থাতেই পাঠকের ব্যক্তিগত তথ্য তৃতীয় পক্ষের কাছে বিক্রি বা অননুমোদিতভাবে সরবরাহ করা হয় না।</p>',
                'meta_description' => 'বাংলা মেইলের গোপনীয়তা নীতি ও তথ্য সুরক্ষা নির্দেশিকা।',
            ],
            [
                'slug' => 'about-us',
                'title_bn' => 'আমাদের সম্পর্কে (About Us)',
                'body_html' => '<p>বাংলা মেইল একটি আধুনিক, বস্তুনিষ্ঠ ও দ্রুতগতির বাংলা অনলাইন সংবাদমাধ্যম। দেশ-বিদেশের সর্বশেষ সংবাদ, রাজনীতি, অর্থনীতি, খেলাধুলা, বিনোদন ও তথ্য-প্রযুক্তির নির্ভরযোগ্য খবর আমরা পাঠকদের কাছে পৌঁছে দিই।</p>',
                'meta_description' => 'বাংলা মেইল সম্পর্কে জানুন।',
            ],
            [
                'slug' => 'contact-us',
                'title_bn' => 'যোগাযোগ (Contact Us)',
                'body_html' => '<p><strong>ঠিকানা:</strong> ৯৭ সোহরাওয়ার্দী এভিনিউ, বারিধারা, ঢাকা ১২১২</p><p><strong>ফোন:</strong> +8809613444433</p><p><strong>ই-মেইল:</strong> contact@banglamail.local</p>',
                'meta_description' => 'বাংলা মেইল অফিসের ঠিকানা ও যোগাযোগের তথ্য।',
            ],
            [
                'slug' => 'team',
                'title_bn' => 'আমাদের টিম (Team)',
                'body_html' => '<p>বাংলা মেইলের সম্পাদকীয় পর্ষদ ও অভিজ্ঞ সাংবাদিক দল ২৪ ঘণ্টা নিরবচ্ছিন্নভাবে সংবাদ সংগ্রহ, যাচাই ও পরিবেশনায় কাজ করে যাচ্ছেন।</p>',
                'meta_description' => 'বাংলা মেইল সম্পাদকীয় পর্ষদ ও সাংবাদিক টিম।',
            ],
            [
                'slug' => 'career',
                'title_bn' => 'ক্যারিয়ার (Career)',
                'body_html' => '<p>বস্তুনিষ্ঠ সাংবাদিকতা ও ডিজিটাল মিডিয়ায় আগ্রহী তরুণদের জন্য বাংলা মেইল সবসময় স্বাগতম জানায়। আপনার সিভি পাঠান: career@banglamail.local</p>',
                'meta_description' => 'বাংলা মেইলে ক্যারিয়ার ও নিয়োগ বিজ্ঞপ্তি।',
            ],
        ];

        foreach ($pages as $data) {
            Page::updateOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, ['is_active' => true]),
            );
        }
    }
}
