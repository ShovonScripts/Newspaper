<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $users = [
            [
                'name' => 'Super Admin',
                'name_bn' => 'নজরুল ইসলাম',
                'slug' => 'nazrul-islam',
                'email' => 'admin@banglamail.local',
                'role' => 'super_admin',
                'designation_bn' => 'ভারপ্রাপ্ত সম্পাদক',
                'bio' => 'বাংলা মেইলের ভারপ্রাপ্ত সম্পাদক।',
            ],
            [
                'name' => 'Executive Editor',
                'name_bn' => 'হারুন জামিল',
                'slug' => 'harun-jamil',
                'email' => 'editor@banglamail.local',
                'role' => 'editor',
                'designation_bn' => 'নির্বাহী সম্পাদক',
                'bio' => 'জাতীয় ও রাজনৈতিক সংবাদ বিভাগের নির্বাহী সম্পাদক।',
            ],
            [
                'name' => 'Sub Editor',
                'name_bn' => 'ফারজানা হক',
                'slug' => 'farzana-haque',
                'email' => 'subeditor@banglamail.local',
                'role' => 'sub_editor',
                'designation_bn' => 'সহ-সম্পাদক',
                'bio' => 'অনলাইন ডেস্ক ও কপি এডিটিং।',
            ],
            [
                'name' => 'Senior Reporter',
                'name_bn' => 'রফিকুল ইসলাম',
                'slug' => 'rafiqul-islam',
                'email' => 'reporter@banglamail.local',
                'role' => 'reporter',
                'designation_bn' => 'জ্যেষ্ঠ প্রতিবেদক',
                'bio' => 'সচিবালয় ও জাতীয় সংবাদ প্রতিবেদক।',
            ],
        ];

        $defaultPassword = Hash::make('password');

        foreach ($users as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                array_merge($data, [
                    'password' => $defaultPassword,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]),
            );
        }
    }
}
