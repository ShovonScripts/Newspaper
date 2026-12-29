<?php

namespace App\Services;

use App\Models\District;
use App\Support\BanglaHelper;
use App\Support\CacheKeys;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;

/**
 * Calculates daily Bangladesh prayer times using solar geometry (Karachi method,
 * Hanafi Asr configurable in config/news.php) for any district latitude/longitude.
 */
class PrayerTimeService
{
    private const NAMES_BN = [
        'fajr' => 'ফজর',
        'sunrise' => 'সূর্যোদয়',
        'dhuhr' => 'জোহর',
        'asr' => 'আসর',
        'maghrib' => 'মাগরিব',
        'isha' => 'ইশা',
    ];

    /**
     * @return array<string, mixed>
     */
    public function getDailyTimes(District $district, ?CarbonInterface $date = null): array
    {
        $tz = (string) config('news.brand.display_timezone', 'Asia/Dhaka');
        $targetDay = $date
            ? Carbon::instance($date)->setTimezone($tz)->startOfDay()
            : Carbon::now($tz)->startOfDay();
        $dateStr = $targetDay->toDateString();

        $base = Cache::remember(
            CacheKeys::prayer($district->slug, $dateStr),
            now()->addHours(24),
            function () use ($district, $targetDay, $dateStr, $tz): array {
                $times24 = $this->calculate($targetDay, (float) $district->lat, (float) $district->lng, 6.0);
                $items = [];

                foreach (['fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha'] as $key) {
                    $time24 = $times24[$key];
                    $items[] = [
                        'key' => $key,
                        'name_bn' => self::NAMES_BN[$key],
                        'time_bn' => BanglaHelper::formatTimeBn($time24),
                        'time_24' => $time24,
                    ];
                }

                $dayBn = BanglaHelper::formatDateBn($targetDay);

                return [
                    'district' => [
                        'name_bn' => $district->name_bn,
                        'slug' => $district->slug,
                    ],
                    'date' => $dateStr,
                    'date_bn' => $dayBn,
                    'hijri_bn' => BanglaHelper::formatHijriBn($targetDay),
                    'times' => $items,
                    'timezone' => $tz,
                ];
            }
        );

        $nowDhaka = Carbon::now($tz);
        $nextPrayer = null;

        foreach ($base['times'] as $item) {
            if ($item['key'] === 'sunrise') {
                continue;
            }
            $startsLocal = Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$item['time_24']}", $tz);
            if ($startsLocal->gt($nowDhaka)) {
                $nextPrayer = [
                    'key' => $item['key'],
                    'name_bn' => $item['name_bn'],
                    'starts_at' => $startsLocal->utc()->toIso8601ZuluString(),
                ];
                break;
            }
        }

        if ($nextPrayer === null) {
            $tomorrow = $targetDay->copy()->addDay();
            $tomorrowTimes = $this->calculate($tomorrow, (float) $district->lat, (float) $district->lng, 6.0);
            $fajrTomorrow = Carbon::createFromFormat('Y-m-d H:i', "{$tomorrow->toDateString()} {$tomorrowTimes['fajr']}", $tz);
            $nextPrayer = [
                'key' => 'fajr',
                'name_bn' => self::NAMES_BN['fajr'],
                'starts_at' => $fajrTomorrow->utc()->toIso8601ZuluString(),
            ];
        }

        unset($base['timezone']);
        $base['next_prayer'] = $nextPrayer;

        return $base;
    }

    /**
     * @return array{fajr:string,sunrise:string,dhuhr:string,asr:string,maghrib:string,isha:string}
     */
    private function calculate(CarbonInterface $date, float $lat, float $lng, float $timezoneOffset): array
    {
        $method = (string) config('news.prayer.method', 'karachi');
        $fajrAngle = $method === 'mwl' ? 18.0 : ($method === 'isna' ? 15.0 : 18.0);
        $ishaAngle = $method === 'mwl' ? 17.0 : ($method === 'isna' ? 15.0 : 18.0);
        $asrFactor = config('news.prayer.asr_school', 'hanafi') === 'shafi' ? 1 : 2;

        $jd = $this->julianDate($date->year, $date->month, $date->day) - $lng / (15.0 * 24.0);
        $d = $jd - 2451545.0;

        $g = $this->fixAngle(357.529 + 0.98560028 * $d);
        $q = $this->fixAngle(280.459 + 0.98564736 * $d);
        $l = $this->fixAngle($q + 1.915 * $this->dsin($g) + 0.020 * $this->dsin(2 * $g));
        $e = 23.439 - 0.00000036 * $d;
        $ra = $this->darctan2($this->dcos($e) * $this->dsin($l), $this->dcos($l)) / 15.0;
        $ra = $this->fixHour($ra);
        $decl = $this->darcsin($this->dsin($e) * $this->dsin($l));
        $eqT = $q / 15.0 - $ra;

        $dhuhr = $this->fixHour(12.0 + $timezoneOffset - $lng / 15.0 - $eqT);
        $sunrise = $dhuhr - $this->sunAngleHour($lat, $decl, 0.833) / 15.0;
        $sunset = $dhuhr + $this->sunAngleHour($lat, $decl, 0.833) / 15.0;
        $fajr = $dhuhr - $this->sunAngleHour($lat, $decl, $fajrAngle) / 15.0;
        $isha = $dhuhr + $this->sunAngleHour($lat, $decl, $ishaAngle) / 15.0;

        $asrAngle = -$this->darccot($asrFactor + $this->dtan(abs($lat - $decl)));
        $asr = $dhuhr + $this->sunAngleHour($lat, $decl, -$asrAngle) / 15.0;

        return [
            'fajr' => $this->hoursToTime($fajr),
            'sunrise' => $this->hoursToTime($sunrise),
            'dhuhr' => $this->hoursToTime($dhuhr),
            'asr' => $this->hoursToTime($asr),
            'maghrib' => $this->hoursToTime($sunset),
            'isha' => $this->hoursToTime($isha),
        ];
    }

    private function julianDate(int $year, int $month, int $day): float
    {
        if ($month <= 2) {
            $year -= 1;
            $month += 12;
        }
        $a = floor($year / 100);
        $b = 2 - $a + floor($a / 4);

        return floor(365.25 * ($year + 4716)) + floor(30.6001 * ($month + 1)) + $day + $b - 1524.5;
    }

    private function sunAngleHour(float $lat, float $decl, float $angle): float
    {
        $cosH = (-$this->dsin($angle) - $this->dsin($lat) * $this->dsin($decl))
            / ($this->dcos($lat) * $this->dcos($decl));
        $cosH = max(-1.0, min(1.0, $cosH));

        return rad2deg(acos($cosH));
    }

    private function hoursToTime(float $hours): string
    {
        $hours = $this->fixHour($hours + 0.5 / 60.0);
        $h = (int) floor($hours);
        $m = (int) floor(($hours - $h) * 60.0);

        return sprintf('%02d:%02d', $h, $m);
    }

    private function fixAngle(float $a): float
    {
        return $a - 360.0 * floor($a / 360.0);
    }

    private function fixHour(float $h): float
    {
        return $h - 24.0 * floor($h / 24.0);
    }

    private function dsin(float $d): float
    {
        return sin(deg2rad($d));
    }

    private function dcos(float $d): float
    {
        return cos(deg2rad($d));
    }

    private function dtan(float $d): float
    {
        return tan(deg2rad($d));
    }

    private function darcsin(float $x): float
    {
        return rad2deg(asin(max(-1.0, min(1.0, $x))));
    }

    private function darctan2(float $y, float $x): float
    {
        return rad2deg(atan2($y, $x));
    }

    private function darccot(float $x): float
    {
        return rad2deg(atan(1.0 / $x));
    }
}
