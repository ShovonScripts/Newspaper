<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use IntlDateFormatter;

/**
 * Single source of truth for Bangla numerals, Asia/Dhaka display formatting,
 * Bangladesh revised Bongabdo calendar, Hijri dates, and relative times.
 */
final class BanglaHelper
{
    private const EN_DIGITS = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    private const BN_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    private const BN_DAYS = [
        0 => 'রবিবার',
        1 => 'সোমবার',
        2 => 'মঙ্গলবার',
        3 => 'বুধবার',
        4 => 'বৃহস্পতিবার',
        5 => 'শুক্রবার',
        6 => 'শনিবার',
    ];

    private const BN_MONTHS = [
        1 => 'জানুয়ারি',
        2 => 'ফেব্রুয়ারি',
        3 => 'মার্চ',
        4 => 'এপ্রিল',
        5 => 'মে',
        6 => 'জুন',
        7 => 'জুলাই',
        8 => 'আগস্ট',
        9 => 'সেপ্টেম্বর',
        10 => 'অক্টোবর',
        11 => 'নভেম্বর',
        12 => 'ডিসেম্বর',
    ];

    private const BONGABDO_MONTHS = [
        1 => 'বৈশাখ',
        2 => 'জ্যৈষ্ঠ',
        3 => 'আষাঢ়',
        4 => 'শ্রাবণ',
        5 => 'ভাদ্র',
        6 => 'আশ্বিন',
        7 => 'কার্তিক',
        8 => 'অগ্রহায়ণ',
        9 => 'পৌষ',
        10 => 'মাঘ',
        11 => 'ফাল্গুন',
        12 => 'চৈত্র',
    ];

    private const HIJRI_MONTHS = [
        1 => 'মহররম',
        2 => 'সফর',
        3 => 'রবিউল আউয়াল',
        4 => 'রবিউস সানি',
        5 => 'জমাদিউল আউয়াল',
        6 => 'জমাদিউস সানি',
        7 => 'রজব',
        8 => 'শাবান',
        9 => 'রমজান',
        10 => 'শাওয়াল',
        11 => 'জিলকদ',
        12 => 'জিলহজ',
    ];

    public static function toBnDigits(string|int|float $value): string
    {
        return str_replace(self::EN_DIGITS, self::BN_DIGITS, (string) $value);
    }

    public static function toEnDigits(string $value): string
    {
        return str_replace(self::BN_DIGITS, self::EN_DIGITS, $value);
    }

    public static function toDhaka(CarbonInterface $utc): Carbon
    {
        return Carbon::instance($utc)->setTimezone(
            (string) config('news.brand.display_timezone', 'Asia/Dhaka')
        );
    }

    public static function formatDateBn(CarbonInterface $utc): string
    {
        $dhaka = self::toDhaka($utc);
        $dayName = self::BN_DAYS[$dhaka->dayOfWeek];
        $day = self::toBnDigits($dhaka->day);
        $month = self::BN_MONTHS[$dhaka->month];
        $year = self::toBnDigits($dhaka->year);

        return "{$dayName}, {$day} {$month}, {$year}";
    }

    public static function formatDateTimeBn(CarbonInterface $utc): string
    {
        $dhaka = self::toDhaka($utc);
        $day = self::toBnDigits($dhaka->day);
        $month = self::BN_MONTHS[$dhaka->month];
        $year = self::toBnDigits($dhaka->year);
        $hour12 = $dhaka->format('h');
        $minute = $dhaka->format('i');
        $meridiem = $dhaka->hour < 12 ? 'এএম' : 'পিএম';

        return "{$day} {$month} {$year}, ".self::toBnDigits("{$hour12}:{$minute}")." {$meridiem}";
    }

    public static function formatTimeBn(string $time24): string
    {
        [$h, $m] = array_map('intval', explode(':', substr(trim($time24), 0, 5)));
        $meridiem = $h < 12 ? 'এএম' : 'পিএম';
        $hour12 = $h % 12;
        if ($hour12 === 0) {
            $hour12 = 12;
        }

        $formatted = sprintf('%02d:%02d', $hour12, $m);

        return self::toBnDigits($formatted)." {$meridiem}";
    }

    /**
     * Bangladesh revised Bengali calendar (Bangla Academy 2019 revision):
     * - Pohela Boishakh = 14 April
     * - Boishakh–Ashwin (1–6): 31 days
     * - Kartik–Magh (7–10), Chaitra (12): 30 days
     * - Falgun (11): 29 days (30 in Gregorian leap year)
     */
    public static function formatBongabdo(CarbonInterface $utc): string
    {
        $dhaka = self::toDhaka($utc);
        $gy = $dhaka->year;
        $isLeap = Carbon::create($gy, 1, 1)->isLeapYear();

        $pohelaBoishakh = Carbon::create($gy, 4, 14, 0, 0, 0, $dhaka->getTimezone());
        if ($dhaka->lt($pohelaBoishakh)) {
            $bnYear = $gy - 594;
            $start = Carbon::create($gy - 1, 4, 14, 0, 0, 0, $dhaka->getTimezone());
        } else {
            $bnYear = $gy - 593;
            $start = $pohelaBoishakh;
        }

        // Leap year applies to the Falgun occurring in the Gregorian year $gy (or $start->year + 1).
        $falgunGregorianYear = $start->year + 1;
        $falgunDays = Carbon::create($falgunGregorianYear, 1, 1)->isLeapYear() ? 30 : 29;
        // Keep $isLeap referenced cleanly via start check
        unset($isLeap);

        $daysInMonth = [
            1 => 31, 2 => 31, 3 => 31, 4 => 31, 5 => 31, 6 => 31,
            7 => 30, 8 => 30, 9 => 30, 10 => 30, 11 => $falgunDays, 12 => 30,
        ];

        $diffDays = (int) $start->startOfDay()->diffInDays($dhaka->copy()->startOfDay());
        $month = 1;
        while ($month < 12 && $diffDays >= $daysInMonth[$month]) {
            $diffDays -= $daysInMonth[$month];
            $month++;
        }
        $day = $diffDays + 1;

        return self::toBnDigits($day).' '.self::BONGABDO_MONTHS[$month].' '.self::toBnDigits($bnYear);
    }

    public static function formatHijriBn(CarbonInterface $utc): string
    {
        $dhaka = self::toDhaka($utc);

        if (class_exists(IntlDateFormatter::class)) {
            $formatter = new IntlDateFormatter(
                'en_US@calendar=islamic-civil',
                IntlDateFormatter::NONE,
                IntlDateFormatter::NONE,
                'Asia/Dhaka',
                IntlDateFormatter::TRADITIONAL,
                'd-M-y'
            );
            $raw = $formatter->format($dhaka->getTimestamp());
            if (is_string($raw) && preg_match('/^(\d+)-(\d+)-(\d+)$/', $raw, $m)) {
                $day = (int) $m[1];
                $month = (int) $m[2];
                $year = (int) $m[3];
                if (isset(self::HIJRI_MONTHS[$month])) {
                    return self::toBnDigits($day).' '.self::HIJRI_MONTHS[$month].' '.self::toBnDigits($year);
                }
            }
        }

        // Fallback arithmetic conversion (Kuwaiti tabular algorithm)
        [$day, $month, $year] = self::gregorianToHijri($dhaka->year, $dhaka->month, $dhaka->day);

        return self::toBnDigits($day).' '.(self::HIJRI_MONTHS[$month] ?? '').' '.self::toBnDigits($year);
    }

    public static function relativeTimeBn(CarbonInterface $utc): string
    {
        $now = Carbon::now('UTC');
        $target = Carbon::instance($utc)->utc();

        $seconds = (int) $target->diffInSeconds($now, true);
        if ($target->gt($now) || $seconds < 60) {
            return 'এইমাত্র';
        }

        $minutes = intdiv($seconds, 60);
        if ($minutes < 60) {
            return self::toBnDigits($minutes).' মিনিট আগে';
        }

        $hours = intdiv($minutes, 60);
        if ($hours < 24) {
            return self::toBnDigits($hours).' ঘণ্টা আগে';
        }

        $days = intdiv($hours, 24);
        if ($days < 7) {
            return self::toBnDigits($days).' দিন আগে';
        }

        return self::formatDateTimeBn($utc);
    }

    public static function roleLabelBn(?string $role): string
    {
        return match ($role) {
            'super_admin' => 'সুপার অ্যাডমিন',
            'editor' => 'সম্পাদক',
            'sub_editor' => 'সহ-সম্পাদক',
            'reporter' => 'প্রতিবেদক',
            default => (string) ($role ?? ''),
        };
    }

    public static function statusLabelBn(?string $status): string
    {
        return match ($status) {
            'published' => 'প্রকাশিত',
            'draft' => 'খসড়া',
            'scheduled' => 'শিডিউলড',
            'archived' => 'আর্কাইভড',
            'trashed' => 'ট্র্যাশড',
            default => (string) ($status ?? ''),
        };
    }

    public static function adTypeLabelBn(?string $type): string
    {
        return match ($type) {
            'image_banner' => 'ইমেজ ব্যানার',
            'script' => 'স্ক্রিপ্ট / HTML',
            default => (string) ($type ?? ''),
        };
    }

    public static function deviceLabelBn(?string $device): string
    {
        return match ($device) {
            'all' => 'সব ডিভাইস',
            'desktop' => 'ডেস্কটপ',
            'mobile' => 'মোবাইল',
            default => (string) ($device ?? ''),
        };
    }

    public static function adFormatLabelBn(?string $format): string
    {
        return match ($format) {
            'leaderboard' => 'লিডারবোর্ড ব্যানার',
            'billboard' => 'বিলবোর্ড ব্যানার',
            'sidebar_rect' => 'সাইডবার বক্স',
            'inline_banner' => 'সংবাদের মাঝে ব্যানার',
            'sticky_bottom' => 'স্টিকি বটম ব্যানার',
            'popup_modal' => 'পপআপ / ইন্টারস্টিশিয়াল',
            'native_card' => 'স্পন্সরড নেটিভ কার্ড',
            default => (string) ($format ?? ''),
        };
    }

    public static function adScheduleLabelBn(?string $status): string
    {
        return match ($status) {
            'running' => 'চলমান',
            'upcoming' => 'আসন্ন',
            'expired' => 'মেয়াদোত্তীর্ণ',
            'inactive' => 'বন্ধ',
            default => (string) ($status ?? ''),
        };
    }

    /**
     * @return array{0:int,1:int,2:int}
     */
    private static function gregorianToHijri(int $y, int $m, int $d): array
    {
        $jd = gregoriantojd($m, $d, $y);
        $l = $jd - 1948440 + 10632;
        $n = (int) floor(($l - 1) / 10631);
        $l = $l - 10631 * $n + 354;
        $j = (int) floor((10985 - $l) / 5316) * (int) floor((50 * $l) / 17719)
            + (int) floor($l / 5670) * (int) floor((43 * $l) / 15238);
        $l = $l - (int) floor((30 - $j) / 15) * (int) floor((17719 * $j) / 50)
            - (int) floor($j / 16) * (int) floor((15238 * $j) / 43) + 29;
        $month = (int) floor((24 * $l) / 709);
        $day = $l - (int) floor((709 * $month) / 24);
        $year = 30 * $n + $j - 30;

        return [$day, $month, $year];
    }
}
