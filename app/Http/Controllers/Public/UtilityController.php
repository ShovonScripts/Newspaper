<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\Division;
use App\Services\ArticleService;
use App\Services\PrayerTimeService;
use App\Support\BanglaHelper;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class UtilityController extends Controller
{
    private const BN_MONTHS = [
        1 => 'জানুয়ারি', 2 => 'ফেব্রুয়ারি', 3 => 'মার্চ', 4 => 'এপ্রিল',
        5 => 'মে', 6 => 'জুন', 7 => 'জুলাই', 8 => 'আগস্ট',
        9 => 'সেপ্টেম্বর', 10 => 'অক্টোবর', 11 => 'নভেম্বর', 12 => 'ডিসেম্বর',
    ];

    public function __construct(
        private readonly ArticleService $articleService,
        private readonly PrayerTimeService $prayerTimeService
    ) {}

    public function countryMap(Request $request): View
    {
        $divisions = Division::query()
            ->orderBy('sort_order')
            ->get(['id', 'name_bn', 'name_en', 'slug', 'sort_order']);

        $districts = District::query()
            ->withCount(['articles' => fn ($q) => $q->published()])
            ->orderBy('name_en')
            ->get(['id', 'division_id', 'name_bn', 'name_en', 'slug', 'svg_id', 'lat', 'lng']);

        $requestedSlug = trim((string) $request->query('district', 'dhaka'));
        $selectedDistrict = $districts->firstWhere('slug', $requestedSlug)
            ?? $districts->firstWhere('slug', 'dhaka')
            ?? $districts->first();

        $initialNews = [
            'district' => null,
            'items' => [],
            'pagination' => ['current_page' => 1, 'last_page' => 1, 'total' => 0],
        ];

        if ($selectedDistrict) {
            $division = $divisions->firstWhere('id', $selectedDistrict->division_id);
            $paginator = $this->articleService->getByDistrict($selectedDistrict, 12);
            $initialNews = [
                'district' => [
                    'name_bn' => $selectedDistrict->name_bn,
                    'slug' => $selectedDistrict->slug,
                    'division_bn' => $division?->name_bn,
                ],
                'items' => $paginator->getCollection()
                    ->map(fn ($article) => $this->articleService->formatSummary($article))
                    ->values()
                    ->all(),
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'total' => $paginator->total(),
                ],
            ];
        }

        $siteName = (string) config('news.brand.name_bn', 'বাংলা মেইল');

        return view('pages.country-map', [
            'seo' => [
                'title' => "সারাদেশ — জেলার খবর | {$siteName}",
                'description' => "বাংলাদেশের ৮ বিভাগ ও ৬৪ জেলার সর্বশেষ সংবাদ ম্যাপ থেকে খুঁজে পড়ুন {$siteName}-এ।",
                'canonical' => url('/country-map'),
            ],
            'divisions' => $divisions,
            'districts' => $districts,
            'initialSlug' => $selectedDistrict?->slug ?? 'dhaka',
            'initialNews' => $initialNews,
        ]);
    }

    public function namazTime(Request $request): View
    {
        $slug = trim((string) $request->query('district', config('news.prayer.default_district', 'dhaka')));
        $district = District::query()->where('slug', $slug)->firstOrFail();
        $tz = (string) config('news.brand.display_timezone', 'Asia/Dhaka');
        $today = Carbon::now($tz)->startOfDay();

        $initial = $this->prayerTimeService->getDailyTimes($district, $today);
        $weekSchedule = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $today->copy()->addDays($i);
            $weekSchedule[] = $this->prayerTimeService->getDailyTimes($district, $day);
        }

        $districts = District::query()
            ->orderBy('name_bn')
            ->get(['id', 'division_id', 'name_bn', 'slug']);

        $divisionalSlugs = ['dhaka', 'chattogram', 'rajshahi', 'khulna', 'barishal', 'sylhet', 'rangpur', 'mymensingh'];
        $quickDistricts = $districts->whereIn('slug', $divisionalSlugs)->values();

        $siteName = (string) config('news.brand.name_bn', 'বাংলা মেইল');

        return view('pages.namaz-time', [
            'seo' => [
                'title' => "{$district->name_bn} নামাজের সময়সূচি | {$siteName}",
                'description' => "আজকের ও আগামী ৭ দিনের {$district->name_bn} জেলার নামাজের সময়সূচি এবং লাইভ কাউন্টডাউন।",
                'canonical' => url('/namaz-time'),
            ],
            'selectedDistrict' => $district,
            'initial' => $initial,
            'weekSchedule' => $weekSchedule,
            'districts' => $districts,
            'quickDistricts' => $quickDistricts,
        ]);
    }

    public function calendar(Request $request): View
    {
        $tz = (string) config('news.brand.display_timezone', 'Asia/Dhaka');
        $nowDhaka = Carbon::now($tz);

        $year = (int) $request->query('year', $nowDhaka->year);
        $month = (int) $request->query('month', $nowDhaka->month);
        $year = max(1970, min(2100, $year));
        $month = max(1, min(12, $month));

        $firstOfMonth = Carbon::create($year, $month, 1, 12, 0, 0, $tz);
        $daysInMonth = $firstOfMonth->daysInMonth;
        $leadingBlanks = $firstOfMonth->dayOfWeek; // 0=Sun..6=Sat

        $days = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $cellDate = Carbon::create($year, $month, $d, 12, 0, 0, $tz);
            $days[] = [
                'day' => $d,
                'day_bn' => BanglaHelper::toBnDigits($d),
                'date_iso' => $cellDate->toDateString(),
                'is_today' => $cellDate->isSameDay($nowDhaka),
                'is_weekend' => in_array($cellDate->dayOfWeek, [Carbon::FRIDAY, Carbon::SATURDAY], true),
                'bongabdo' => BanglaHelper::formatBongabdo($cellDate),
                'hijri' => BanglaHelper::formatHijriBn($cellDate),
            ];
        }

        $prev = $firstOfMonth->copy()->subMonth();
        $next = $firstOfMonth->copy()->addMonth();
        $monthTitleBn = self::BN_MONTHS[$month].' '.BanglaHelper::toBnDigits($year);
        $siteName = (string) config('news.brand.name_bn', 'বাংলা মেইল');

        return view('pages.calendar', [
            'seo' => [
                'title' => "ক্যালেন্ডার — {$monthTitleBn} | {$siteName}",
                'description' => "ইংরেজি, বাংলা (বঙ্গাব্দ) ও হিজরি সমন্বিত ক্যালেন্ডার — {$monthTitleBn}।",
                'canonical' => url('/calendar'),
            ],
            'monthTitleBn' => $monthTitleBn,
            'leadingBlanks' => $leadingBlanks,
            'days' => $days,
            'prevUrl' => "/calendar?year={$prev->year}&month={$prev->month}",
            'nextUrl' => "/calendar?year={$next->year}&month={$next->month}",
            'todayGregorianBn' => BanglaHelper::formatDateBn($nowDhaka),
            'todayBongabdoBn' => BanglaHelper::formatBongabdo($nowDhaka),
            'todayHijriBn' => BanglaHelper::formatHijriBn($nowDhaka),
        ]);
    }

    public function converter(): View
    {
        $siteName = (string) config('news.brand.name_bn', 'বাংলা মেইল');

        return view('pages.converter', [
            'seo' => [
                'title' => "বাংলা কনভার্টার (ইউনিকোড ↔ বিজয়) | {$siteName}",
                'description' => 'দ্রুত ও নির্ভুলভাবে ইউনিকোড থেকে বিজয় (ANSI) এবং বিজয় থেকে ইউনিকোড বাংলা লেখা রূপান্তর করুন।',
                'canonical' => url('/converter'),
            ],
        ]);
    }
}
