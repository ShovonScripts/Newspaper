<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Division;
use Illuminate\Database\Seeder;

class DivisionDistrictSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'name_bn' => 'ঢাকা', 'name_en' => 'Dhaka', 'slug' => 'dhaka', 'sort_order' => 1,
                'districts' => [
                    ['ঢাকা', 'Dhaka', 'dhaka', 23.810332, 90.412518],
                    ['গাজীপুর', 'Gazipur', 'gazipur', 23.999941, 90.420273],
                    ['কিশোরগঞ্জ', 'Kishoreganj', 'kishoreganj', 24.444937, 90.776575],
                    ['মানিকগঞ্জ', 'Manikganj', 'manikganj', 23.864400, 90.004700],
                    ['মুন্সীগঞ্জ', 'Munshiganj', 'munshiganj', 23.542200, 90.530500],
                    ['নারায়ণগঞ্জ', 'Narayanganj', 'narayanganj', 23.623800, 90.500000],
                    ['নরসিংদী', 'Narsingdi', 'narsingdi', 23.932233, 90.715410],
                    ['টাঙ্গাইল', 'Tangail', 'tangail', 24.251300, 89.916700],
                    ['ফরিদপুর', 'Faridpur', 'faridpur', 23.607082, 89.842941],
                    ['গোপালগঞ্জ', 'Gopalganj', 'gopalganj', 23.005086, 89.826606],
                    ['মাদারীপুর', 'Madaripur', 'madaripur', 23.164102, 90.189681],
                    ['রাজবাড়ী', 'Rajbari', 'rajbari', 23.757431, 89.644466],
                    ['শরীয়তপুর', 'Shariatpur', 'shariatpur', 23.242321, 90.434771],
                ],
            ],
            [
                'name_bn' => 'চট্টগ্রাম', 'name_en' => 'Chattogram', 'slug' => 'chattogram', 'sort_order' => 2,
                'districts' => [
                    ['চট্টগ্রাম', 'Chattogram', 'chattogram', 22.356851, 91.783182],
                    ['কক্সবাজার', "Cox's Bazar", 'coxs-bazar', 21.427228, 92.005807],
                    ['বান্দরবান', 'Bandarban', 'bandarban', 22.195327, 92.218377],
                    ['ব্রাহ্মণবাড়িয়া', 'Brahmanbaria', 'brahmanbaria', 23.957090, 91.111929],
                    ['চাঁদপুর', 'Chandpur', 'chandpur', 23.233258, 90.671291],
                    ['কুমিল্লা', 'Cumilla', 'cumilla', 23.460657, 91.180906],
                    ['ফেনী', 'Feni', 'feni', 23.015913, 91.397583],
                    ['খাগড়াছড়ি', 'Khagrachhari', 'khagrachhari', 23.119285, 91.984663],
                    ['লক্ষ্মীপুর', 'Lakshmipur', 'lakshmipur', 22.942477, 90.841184],
                    ['নোয়াখালী', 'Noakhali', 'noakhali', 22.869563, 91.099398],
                    ['রাঙ্গামাটি', 'Rangamati', 'rangamati', 22.653300, 92.178900],
                ],
            ],
            [
                'name_bn' => 'রাজশাহী', 'name_en' => 'Rajshahi', 'slug' => 'rajshahi', 'sort_order' => 3,
                'districts' => [
                    ['রাজশাহী', 'Rajshahi', 'rajshahi', 24.374515, 88.604166],
                    ['বগুড়া', 'Bogura', 'bogura', 24.846523, 89.377755],
                    ['জয়পুরহাট', 'Joypurhat', 'joypurhat', 25.096800, 89.022700],
                    ['নওগাঁ', 'Naogaon', 'naogaon', 24.793600, 88.931800],
                    ['নাটোর', 'Natore', 'natore', 24.420556, 89.000282],
                    ['চাঁপাইনবাবগঞ্জ', 'Chapainawabganj', 'chapainawabganj', 24.596503, 88.277512],
                    ['পাবনা', 'Pabna', 'pabna', 24.006355, 89.237201],
                    ['সিরাজগঞ্জ', 'Sirajganj', 'sirajganj', 24.453398, 89.700682],
                ],
            ],
            [
                'name_bn' => 'খুলনা', 'name_en' => 'Khulna', 'slug' => 'khulna', 'sort_order' => 4,
                'districts' => [
                    ['খুলনা', 'Khulna', 'khulna', 22.845641, 89.540328],
                    ['বাগেরহাট', 'Bagerhat', 'bagerhat', 22.651568, 89.785938],
                    ['চুয়াডাঙ্গা', 'Chuadanga', 'chuadanga', 23.640196, 88.841841],
                    ['যশোর', 'Jashore', 'jashore', 23.166430, 89.208113],
                    ['ঝিনাইদহ', 'Jhenaidah', 'jhenaidah', 23.544818, 89.153921],
                    ['কুষ্টিয়া', 'Kushtia', 'kushtia', 23.901258, 89.120482],
                    ['মাগুরা', 'Magura', 'magura', 23.487337, 89.419956],
                    ['মেহেরপুর', 'Meherpur', 'meherpur', 23.762213, 88.631821],
                    ['নড়াইল', 'Narail', 'narail', 23.172534, 89.512672],
                    ['সাতক্ষীরা', 'Satkhira', 'satkhira', 22.718500, 89.070500],
                ],
            ],
            [
                'name_bn' => 'বরিশাল', 'name_en' => 'Barishal', 'slug' => 'barishal', 'sort_order' => 5,
                'districts' => [
                    ['বরিশাল', 'Barishal', 'barishal', 22.701002, 90.353451],
                    ['বরগুনা', 'Barguna', 'barguna', 22.095300, 90.112100],
                    ['ভোলা', 'Bhola', 'bhola', 22.685923, 90.648179],
                    ['ঝালকাঠি', 'Jhalokati', 'jhalokati', 22.640600, 90.198700],
                    ['পটুয়াখালী', 'Patuakhali', 'patuakhali', 22.359632, 90.329871],
                    ['পিরোজপুর', 'Pirojpur', 'pirojpur', 22.584100, 89.972000],
                ],
            ],
            [
                'name_bn' => 'সিলেট', 'name_en' => 'Sylhet', 'slug' => 'sylhet', 'sort_order' => 6,
                'districts' => [
                    ['সিলেট', 'Sylhet', 'sylhet', 24.894929, 91.868706],
                    ['হবিগঞ্জ', 'Habiganj', 'habiganj', 24.374945, 91.415530],
                    ['মৌলভীবাজার', 'Moulvibazar', 'moulvibazar', 24.482934, 91.777417],
                    ['সুনামগঞ্জ', 'Sunamganj', 'sunamganj', 25.065804, 91.395012],
                ],
            ],
            [
                'name_bn' => 'রংপুর', 'name_en' => 'Rangpur', 'slug' => 'rangpur', 'sort_order' => 7,
                'districts' => [
                    ['রংপুর', 'Rangpur', 'rangpur', 25.743892, 89.275227],
                    ['দিনাজপুর', 'Dinajpur', 'dinajpur', 25.621706, 88.635450],
                    ['গাইবান্ধা', 'Gaibandha', 'gaibandha', 25.328751, 89.528088],
                    ['কুড়িগ্রাম', 'Kurigram', 'kurigram', 25.805445, 89.636174],
                    ['লালমনিরহাট', 'Lalmonirhat', 'lalmonirhat', 25.992300, 89.284700],
                    ['নীলফামারী', 'Nilphamari', 'nilphamari', 25.931794, 88.856006],
                    ['পঞ্চগড়', 'Panchagarh', 'panchagarh', 26.341100, 88.554161],
                    ['ঠাকুরগাঁও', 'Thakurgaon', 'thakurgaon', 26.033695, 88.461683],
                ],
            ],
            [
                'name_bn' => 'ময়মনসিংহ', 'name_en' => 'Mymensingh', 'slug' => 'mymensingh', 'sort_order' => 8,
                'districts' => [
                    ['ময়মনসিংহ', 'Mymensingh', 'mymensingh', 24.747149, 90.420273],
                    ['জামালপুর', 'Jamalpur', 'jamalpur', 24.937533, 89.937775],
                    ['নেত্রকোনা', 'Netrokona', 'netrokona', 24.870955, 90.727887],
                    ['শেরপুর', 'Sherpur', 'sherpur', 25.020493, 90.015297],
                ],
            ],
        ];

        foreach ($data as $divData) {
            $division = Division::updateOrCreate(
                ['slug' => $divData['slug']],
                [
                    'name_bn' => $divData['name_bn'],
                    'name_en' => $divData['name_en'],
                    'sort_order' => $divData['sort_order'],
                ],
            );

            foreach ($divData['districts'] as [$nameBn, $nameEn, $slug, $lat, $lng]) {
                District::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'division_id' => $division->id,
                        'name_bn' => $nameBn,
                        'name_en' => $nameEn,
                        'svg_id' => "bd-{$slug}",
                        'lat' => $lat,
                        'lng' => $lng,
                    ],
                );
            }
        }
    }
}
