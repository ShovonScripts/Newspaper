<?php

namespace Tests\Unit;

use App\Support\BanglaHelper;
use App\Support\HtmlSanitizer;
use Carbon\Carbon;
use Tests\TestCase;

class SupportServicesTest extends TestCase
{
    public function test_bangla_helper_converts_digits_and_formats_dates(): void
    {
        $this->assertSame('১২৩৪৫৬৭৮৯০', BanglaHelper::toBnDigits('1234567890'));
        $this->assertSame('2026', BanglaHelper::toEnDigits('২০২৬'));

        $utc = Carbon::create(2026, 12, 29, 5, 40, 0, 'UTC'); // 11:40 AM Dhaka (Tuesday)
        $this->assertSame('মঙ্গলবার, ২৯ ডিসেম্বর, ২০২৬', BanglaHelper::formatDateBn($utc));
        $this->assertSame('২৯ ডিসেম্বর ২০২৬, ১১:৪০ এএম', BanglaHelper::formatDateTimeBn($utc));
        $this->assertSame('০৫:২১ পিএম', BanglaHelper::formatTimeBn('17:21'));
        $this->assertSame('১২:০০ এএম', BanglaHelper::formatTimeBn('00:00'));

        // Pohela Boishakh check: 14 April 2026 = 1 Boishakh 1433
        $boishakh = Carbon::create(2026, 4, 14, 6, 0, 0, 'UTC');
        $this->assertSame('১ বৈশাখ ১৪৩৩', BanglaHelper::formatBongabdo($boishakh));

        $hijri = BanglaHelper::formatHijriBn($utc);
        $this->assertNotEmpty($hijri);
        $this->assertMatchesRegularExpression('/[০-৯]+/', $hijri);

        $this->assertSame('এইমাত্র', BanglaHelper::relativeTimeBn(now('UTC')->subSeconds(20)));
        $this->assertSame('১৫ মিনিট আগে', BanglaHelper::relativeTimeBn(now('UTC')->subMinutes(15)));
        $this->assertSame('২ ঘণ্টা আগে', BanglaHelper::relativeTimeBn(now('UTC')->subHours(2)));
        $this->assertSame('৩ দিন আগে', BanglaHelper::relativeTimeBn(now('UTC')->subDays(3)));
    }

    public function test_html_sanitizer_strips_xss_and_preserves_safe_editorial_markup(): void
    {
        $sanitizer = new HtmlSanitizer();

        $dirty = '<p>বৈধ লেখা</p>'
            .'<script>alert("xss")</script>'
            .'<img src="https://example.com/a.jpg" onerror="alert(1)" alt="photo">'
            .'<blockquote>উদ্ধৃতি</blockquote>'
            .'<figure><img src="https://example.com/b.jpg" alt="b"><figcaption>ক্যাপশন</figcaption></figure>'
            .'<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ" width="560" height="315"></iframe>'
            .'<iframe src="https://evil.example/embed"></iframe>';

        $clean = $sanitizer->clean($dirty);

        $this->assertStringContainsString('<p>বৈধ লেখা</p>', $clean);
        $this->assertStringContainsString('<blockquote>উদ্ধৃতি</blockquote>', $clean);
        $this->assertStringContainsString('<figure>', $clean);
        $this->assertStringContainsString('<figcaption>ক্যাপশন</figcaption>', $clean);
        $this->assertStringContainsString('youtube.com/embed/dQw4w9WgXcQ', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('evil.example', $clean);
    }
}
