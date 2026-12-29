<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Support\ActivityLogger;
use App\Support\BanglaHelper;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EditorialCalendarController extends Controller
{
    public function index(Request $request): View
    {
        $tz = (string) config('news.brand.display_timezone', 'Asia/Dhaka');
        $month = (string) $request->query('month', now($tz)->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now($tz)->format('Y-m');
        }

        $payload = $this->buildMonthPayload($request, $month);
        $categories = Category::query()->whereNull('parent_id')->orderBy('nav_order')->get(['id', 'name_bn']);

        return view('admin.calendar.index', [
            'calendarProps' => [
                'initial' => $payload,
                'categories' => $categories->toArray(),
                'canManage' => $request->user()?->isEditorialManager() ?? false,
                'urls' => [
                    'data' => route('admin.calendar.data'),
                    'reschedule_base' => url('/admin/calendar/reschedule'),
                    'quick_schedule' => route('admin.calendar.quick-schedule'),
                    'create_article' => route('admin.articles.create'),
                ],
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $tz = (string) config('news.brand.display_timezone', 'Asia/Dhaka');
        $month = (string) $request->query('month', now($tz)->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now($tz)->format('Y-m');
        }

        return response()->json($this->buildMonthPayload($request, $month));
    }

    public function reschedule(Request $request, Article $article): JsonResponse
    {
        $validated = $request->validate([
            'scheduled_at' => ['required', 'date'],
            'status' => ['nullable', Rule::in(['draft', 'scheduled', 'published'])],
        ]);

        $tz = (string) config('news.brand.display_timezone', 'Asia/Dhaka');
        $targetUtc = Carbon::parse($validated['scheduled_at'], $tz)->utc();

        $nextStatus = $validated['status'] ?? $article->status;
        if ($nextStatus === 'draft' && $targetUtc->isFuture()) {
            $nextStatus = 'scheduled';
        }

        $article->update([
            'published_at' => $targetUtc,
            'status' => $nextStatus,
        ]);

        ActivityLogger::log(
            'calendar.rescheduled',
            "প্রকাশনা সময় পরিবর্তন (#{$article->id}): {$article->title}",
            $article,
            ['published_at' => $targetUtc->toIso8601String(), 'status' => $nextStatus]
        );

        $month = Carbon::parse($validated['scheduled_at'], $tz)->format('Y-m');

        return response()->json([
            'message' => 'সংবাদের প্রকাশনা সময় সফলভাবে হালনাগাদ হয়েছে।',
            'payload' => $this->buildMonthPayload($request, $month),
        ]);
    }

    public function quickSchedule(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:300'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'scheduled_at' => ['required', 'date'],
            'status' => ['required', Rule::in(['draft', 'scheduled'])],
        ]);

        $tz = (string) config('news.brand.display_timezone', 'Asia/Dhaka');
        $targetUtc = Carbon::parse($validated['scheduled_at'], $tz)->utc();
        $user = $request->user();

        $article = Article::create([
            'category_id' => (int) $validated['category_id'],
            'author_id' => $user?->id,
            'reporter_name' => $user?->designation_bn ?: ($user?->name_bn ?: $user?->name),
            'title' => $validated['title'],
            'slug' => Str::limit(Str::slug($validated['title']), 280, '') ?: 'plan-'.time(),
            'body_html' => '<p>প্রতিবেদনটি এখানে বিস্তারিত লিখুন...</p>',
            'status' => $validated['status'],
            'published_at' => $targetUtc,
        ]);

        ActivityLogger::log('calendar.quick_slot', "ক্যালেন্ডারে নতুন স্লট তৈরি: {$article->title}", $article);

        $month = Carbon::parse($validated['scheduled_at'], $tz)->format('Y-m');

        return response()->json([
            'message' => 'ক্যালেন্ডারে নতুন সংবাদ স্লট যুক্ত হয়েছে।',
            'edit_url' => route('admin.articles.edit', $article),
            'payload' => $this->buildMonthPayload($request, $month),
        ], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildMonthPayload(Request $request, string $month): array
    {
        $tz = (string) config('news.brand.display_timezone', 'Asia/Dhaka');
        $categoryId = (int) $request->query('category_id', 0);
        $statusFilter = trim((string) $request->query('status', ''));

        $monthStartDhaka = Carbon::createFromFormat('Y-m-d', "{$month}-01", $tz)->startOfDay();
        $monthEndDhaka = $monthStartDhaka->copy()->endOfMonth()->endOfDay();

        $startUtc = $monthStartDhaka->copy()->utc();
        $endUtc = $monthEndDhaka->copy()->utc();

        $user = $request->user();
        $isManager = $user?->isEditorialManager() ?? false;

        $articles = Article::query()
            ->with(['category:id,name_bn', 'author:id,name,name_bn'])
            ->when(! $isManager && $user?->hasRole('reporter'), fn ($qb) => $qb->where('author_id', $user->id))
            ->when($categoryId > 0, fn ($qb) => $qb->where('category_id', $categoryId))
            ->when($statusFilter !== '', fn ($qb) => $qb->where('status', $statusFilter))
            ->where(function ($qb) use ($startUtc, $endUtc): void {
                $qb->whereBetween('published_at', [$startUtc, $endUtc])
                    ->orWhere(function ($sub) use ($startUtc, $endUtc): void {
                        $sub->whereNull('published_at')->whereBetween('created_at', [$startUtc, $endUtc]);
                    });
            })
            ->orderBy('published_at')
            ->orderBy('id')
            ->limit(400)
            ->get(['id', 'category_id', 'author_id', 'title', 'status', 'seo_score', 'published_at', 'created_at']);

        $byDate = [];
        $counts = ['published' => 0, 'scheduled' => 0, 'draft' => 0];

        foreach ($articles as $art) {
            $moment = ($art->published_at ?? $art->created_at ?? now())->copy()->setTimezone($tz);
            $dateKey = $moment->format('Y-m-d');
            if (isset($counts[$art->status])) {
                $counts[$art->status]++;
            }

            $byDate[$dateKey][] = [
                'id' => $art->id,
                'title' => $art->title,
                'status' => $art->status,
                'status_bn' => BanglaHelper::statusLabelBn($art->status),
                'category_bn' => $art->category?->name_bn ?? '—',
                'author_bn' => $art->author ? ($art->author->name_bn ?: $art->author->name) : 'স্টাফ',
                'seo_score' => (int) ($art->seo_score ?? 0),
                'time_bn' => BanglaHelper::toBnDigits($moment->format('H:i')),
                'datetime_local' => $moment->format('Y-m-d\TH:i'),
                'edit_url' => route('admin.articles.edit', $art),
            ];
        }

        // Build full calendar grid (Sunday-first or Saturday-first — Saturday-first is standard Bangladesh week!)
        $days = [];
        $todayKey = now($tz)->format('Y-m-d');
        $firstDayOfWeek = ($monthStartDhaka->dayOfWeek + 1) % 7; // Sat=0, Sun=1, ..., Fri=6

        for ($pad = 0; $pad < $firstDayOfWeek; $pad++) {
            $days[] = ['is_pad' => true];
        }

        $cursor = $monthStartDhaka->copy();
        while ($cursor->lte($monthEndDhaka)) {
            $key = $cursor->format('Y-m-d');
            $days[] = [
                'is_pad' => false,
                'date' => $key,
                'day_num' => $cursor->day,
                'day_bn' => BanglaHelper::toBnDigits($cursor->day),
                'is_today' => $key === $todayKey,
                'events' => $byDate[$key] ?? [],
            ];
            $cursor->addDay();
        }

        $monthNamesBn = [
            1 => 'জানুয়ারি', 2 => 'ফেব্রুয়ারি', 3 => 'মার্চ', 4 => 'এপ্রিল',
            5 => 'মে', 6 => 'জুন', 7 => 'জুলাই', 8 => 'আগস্ট',
            9 => 'সেপ্টেম্বর', 10 => 'অক্টোবর', 11 => 'নভেম্বর', 12 => 'ডিসেম্বর',
        ];

        $upcomingQueue = Article::query()
            ->with(['category:id,name_bn'])
            ->where('status', 'scheduled')
            ->orderBy('published_at')
            ->limit(10)
            ->get(['id', 'category_id', 'title', 'published_at', 'status'])
            ->map(function (Article $a) use ($tz): array {
                $m = ($a->published_at ?? now())->copy()->setTimezone($tz);

                return [
                    'id' => $a->id,
                    'title' => $a->title,
                    'category_bn' => $a->category?->name_bn ?? '—',
                    'when_bn' => BanglaHelper::toBnDigits($m->format('d/m H:i')),
                    'datetime_local' => $m->format('Y-m-d\TH:i'),
                    'edit_url' => route('admin.articles.edit', $a),
                ];
            })
            ->all();

        return [
            'month' => $month,
            'month_label_bn' => ($monthNamesBn[$monthStartDhaka->month] ?? '').' '.BanglaHelper::toBnDigits($monthStartDhaka->year),
            'prev_month' => $monthStartDhaka->copy()->subMonth()->format('Y-m'),
            'next_month' => $monthStartDhaka->copy()->addMonth()->format('Y-m'),
            'today_month' => now($tz)->format('Y-m'),
            'counts' => [
                'published' => $counts['published'],
                'published_bn' => BanglaHelper::toBnDigits($counts['published']),
                'scheduled' => $counts['scheduled'],
                'scheduled_bn' => BanglaHelper::toBnDigits($counts['scheduled']),
                'draft' => $counts['draft'],
                'draft_bn' => BanglaHelper::toBnDigits($counts['draft']),
            ],
            'days' => $days,
            'upcoming_queue' => $upcomingQueue,
        ];
    }
}
