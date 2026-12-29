<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Category;
use App\Models\Media;
use App\Models\Tag;
use App\Models\User;
use App\Support\BanglaHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class CommandCenterController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $user = $request->user();
        $isManager = $user?->isEditorialManager() ?? false;
        $isSuper = $user?->hasRole('super_admin') ?? false;
        $q = trim((string) $request->query('q', ''));

        $actions = [
            ['label' => 'নতুন সংবাদ লিখুন', 'hint' => 'আর্টিকেল স্টুডিও', 'url' => route('admin.articles.create'), 'group' => 'দ্রুত অ্যাকশন'],
            ['label' => 'সংবাদ তালিকা দেখুন', 'hint' => 'সব সংবাদ ও ফিল্টার', 'url' => route('admin.articles.index'), 'group' => 'নেভিগেশন'],
            ['label' => 'প্রো মিডিয়া স্টুডিও', 'hint' => 'আপলোড, ফোল্ডার ও ক্রপ', 'url' => route('admin.media.index'), 'group' => 'নেভিগেশন'],
            ['label' => 'প্রকাশনা ক্যালেন্ডার', 'hint' => 'মাসিক নিউজরুম শিডিউল', 'url' => route('admin.calendar.index'), 'group' => 'নেভিগেশন'],
            ['label' => 'আমার প্রোফাইল', 'hint' => 'তথ্য ও পাসওয়ার্ড', 'url' => route('admin.profile.edit'), 'group' => 'অ্যাকাউন্ট'],
        ];

        if ($isManager) {
            $actions = array_merge($actions, [
                ['label' => 'নিউজরুম অ্যানালিটিক্স', 'hint' => 'পাঠক, বিভাগ ও লেখক রিপোর্ট', 'url' => route('admin.analytics.index'), 'group' => 'অ্যানালিটিক্স ও SEO'],
                ['label' => 'SEO কমান্ড সেন্টার', 'hint' => 'অডিট, সাইটম্যাপ ও রিডাইরেক্ট', 'url' => route('admin.seo.index'), 'group' => 'অ্যানালিটিক্স ও SEO'],
                ['label' => 'লিড অর্ডার (১–৮)', 'hint' => 'হোমপেজ লিড সাজান', 'url' => route('admin.articles.leads'), 'group' => 'সম্পাদকীয়'],
                ['label' => 'ব্রেকিং ও বিশেষ আয়োজন', 'hint' => 'টিকার ও বিশেষ বক্স', 'url' => route('admin.articles.breaking'), 'group' => 'সম্পাদকীয়'],
                ['label' => 'বিভাগসমূহ', 'hint' => 'ক্যাটাগরি ও ন্যাভিগেশন', 'url' => route('admin.categories.index'), 'group' => 'কনটেন্ট'],
                ['label' => 'টপিক ও ট্রেন্ডিং ট্যাগ', 'hint' => 'আলোচিত খবর', 'url' => route('admin.tags.index'), 'group' => 'কনটেন্ট'],
                ['label' => 'মাল্টিমিডিয়া ভিডিও', 'hint' => 'YouTube ভিডিও', 'url' => route('admin.videos.index'), 'group' => 'কনটেন্ট'],
                ['label' => 'ছবিঘর (ফটো গ্যালারি)', 'hint' => 'ফটো অ্যালবাম', 'url' => route('admin.galleries.index'), 'group' => 'কনটেন্ট'],
                ['label' => 'অনলাইন জরিপ', 'hint' => 'পাঠক পোল', 'url' => route('admin.polls.index'), 'group' => 'কনটেন্ট'],
                ['label' => 'বিজ্ঞাপন স্লট', 'hint' => 'অ্যাড ম্যানেজার', 'url' => route('admin.ads.index'), 'group' => 'কনটেন্ট'],
                ['label' => 'স্ট্যাটিক পেজ', 'hint' => 'গোপনীয়তা ও নীতিমালা', 'url' => route('admin.pages.index'), 'group' => 'কনটেন্ট'],
            ]);
        }

        if ($isSuper) {
            $actions = array_merge($actions, [
                ['label' => 'ব্যবহারকারী ও রোল', 'hint' => 'টিম ম্যানেজমেন্ট', 'url' => route('admin.users.index'), 'group' => 'সিস্টেম'],
                ['label' => 'অ্যাক্টিভিটি ও অডিট লগ', 'hint' => 'নিরাপত্তা ইতিহাস', 'url' => route('admin.activity-logs.index'), 'group' => 'সিস্টেম'],
                ['label' => 'সাইট সেটিংস ও ব্র্যান্ডিং', 'hint' => 'লোগো, রঙ ও সিস্টেম', 'url' => route('admin.settings.index'), 'group' => 'সিস্টেম'],
            ]);
        }

        if ($q === '') {
            $recentArticles = Article::query()
                ->when(! $isManager && $user?->hasRole('reporter'), fn ($qb) => $qb->where('author_id', $user->id))
                ->orderByDesc('updated_at')
                ->limit(5)
                ->get(['id', 'title', 'status', 'seo_score'])
                ->map(fn (Article $a): array => [
                    'label' => $a->title,
                    'hint' => '#'.BanglaHelper::toBnDigits($a->id).' · '.BanglaHelper::statusLabelBn($a->status).' · SEO '.BanglaHelper::toBnDigits((int) $a->seo_score),
                    'url' => route('admin.articles.edit', $a),
                    'group' => 'সাম্প্রতিক সংবাদ',
                ])
                ->all();

            return response()->json([
                'results' => array_merge(array_slice($actions, 0, 8), $recentArticles),
            ]);
        }

        $qLower = mb_strtolower($q, 'UTF-8');
        $matchedActions = array_values(array_filter($actions, function (array $act) use ($qLower): bool {
            return str_contains(mb_strtolower($act['label'], 'UTF-8'), $qLower)
                || str_contains(mb_strtolower($act['hint'], 'UTF-8'), $qLower);
        }));

        $articles = Article::query()
            ->when(! $isManager && $user?->hasRole('reporter'), fn ($qb) => $qb->where('author_id', $user->id))
            ->where(function ($qb) use ($q): void {
                $qb->where('title', 'like', "%{$q}%");
                if (ctype_digit($q)) {
                    $qb->orWhere('id', (int) $q);
                }
            })
            ->orderByDesc('id')
            ->limit(6)
            ->get(['id', 'title', 'status', 'seo_score'])
            ->map(fn (Article $a): array => [
                'label' => $a->title,
                'hint' => '#'.BanglaHelper::toBnDigits($a->id).' · '.BanglaHelper::statusLabelBn($a->status).' · SEO '.BanglaHelper::toBnDigits((int) $a->seo_score),
                'url' => route('admin.articles.edit', $a),
                'group' => 'সংবাদসমূহ',
            ])
            ->all();

        $media = Media::query()
            ->where(function ($qb) use ($q): void {
                $qb->where('original_name', 'like', "%{$q}%")
                    ->orWhere('caption', 'like', "%{$q}%")
                    ->orWhere('tags_csv', 'like', "%{$q}%");
            })
            ->orderByDesc('id')
            ->limit(4)
            ->get(['id', 'original_name', 'caption', 'folder'])
            ->map(fn (Media $m): array => [
                'label' => $m->caption ?: $m->original_name,
                'hint' => 'মিডিয়া · '.(Media::FOLDERS[$m->folder ?: 'general'] ?? 'সাধারণ'),
                'url' => route('admin.media.index', ['q' => $q]),
                'group' => 'মিডিয়া লাইব্রেরি',
            ])
            ->all();

        $extra = [];
        if ($isManager) {
            $cats = Category::query()
                ->where('name_bn', 'like', "%{$q}%")
                ->orWhere('slug', 'like', "%{$q}%")
                ->limit(4)
                ->get(['id', 'name_bn', 'slug'])
                ->map(fn (Category $c): array => [
                    'label' => $c->name_bn,
                    'hint' => '/'.$c->slug,
                    'url' => route('admin.categories.edit', $c),
                    'group' => 'বিভাগসমূহ',
                ])
                ->all();

            $tags = Tag::query()
                ->where('name_bn', 'like', "%{$q}%")
                ->limit(4)
                ->get(['id', 'name_bn', 'slug'])
                ->map(fn (Tag $t): array => [
                    'label' => '#'.$t->name_bn,
                    'hint' => 'টপিক ট্যাগ',
                    'url' => route('admin.tags.index', ['q' => $t->name_bn]),
                    'group' => 'ট্যাগ',
                ])
                ->all();

            $extra = array_merge($cats, $tags);
        }

        if ($isSuper) {
            $users = User::query()
                ->where('name', 'like', "%{$q}%")
                ->orWhere('name_bn', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")
                ->limit(4)
                ->get(['id', 'name', 'name_bn', 'role'])
                ->map(fn (User $u): array => [
                    'label' => $u->name_bn ?: $u->name,
                    'hint' => BanglaHelper::roleLabelBn($u->role),
                    'url' => route('admin.users.edit', $u),
                    'group' => 'ব্যবহারকারী',
                ])
                ->all();
            $extra = array_merge($extra, $users);
        }

        return response()->json([
            'results' => array_merge(array_slice($matchedActions, 0, 5), $articles, $media, $extra),
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $user = $request->user();
        $isManager = $user?->isEditorialManager() ?? false;

        $draftsQuery = Article::query()
            ->where('status', 'draft')
            ->when(! $isManager && $user?->hasRole('reporter'), fn ($qb) => $qb->where('author_id', $user->id));

        $draftCount = $draftsQuery->count();
        $pendingDrafts = (clone $draftsQuery)
            ->with('author:id,name,name_bn')
            ->orderByDesc('updated_at')
            ->limit(4)
            ->get(['id', 'title', 'author_id', 'updated_at'])
            ->map(fn (Article $a): array => [
                'id' => $a->id,
                'title' => $a->title,
                'author' => $a->author ? ($a->author->name_bn ?: $a->author->name) : 'স্টাফ',
                'time_bn' => $a->updated_at ? BanglaHelper::relativeTimeBn($a->updated_at) : '',
                'url' => route('admin.articles.edit', $a),
            ])
            ->all();

        $scheduledCount = Article::query()->where('status', 'scheduled')->count();
        $lowSeoCount = $isManager
            ? Article::query()->published()->where('seo_score', '<', 55)->count()
            : 0;

        $recentLogs = ($isManager && Schema::hasTable('activity_logs'))
            ? ActivityLog::query()
                ->with('user:id,name,name_bn')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->map(fn (ActivityLog $l): array => [
                    'id' => $l->id,
                    'user' => $l->user ? ($l->user->name_bn ?: $l->user->name) : 'সিস্টেম',
                    'description' => $l->description,
                    'time_bn' => $l->created_at ? BanglaHelper::relativeTimeBn($l->created_at) : '',
                ])
                ->all()
            : [];

        $badgeTotal = $draftCount + $scheduledCount;

        return response()->json([
            'badge_total' => $badgeTotal,
            'badge_total_bn' => BanglaHelper::toBnDigits($badgeTotal),
            'counts' => [
                'drafts' => $draftCount,
                'drafts_bn' => BanglaHelper::toBnDigits($draftCount),
                'scheduled' => $scheduledCount,
                'scheduled_bn' => BanglaHelper::toBnDigits($scheduledCount),
                'low_seo' => $lowSeoCount,
                'low_seo_bn' => BanglaHelper::toBnDigits($lowSeoCount),
            ],
            'pending_drafts' => $pendingDrafts,
            'recent_logs' => $recentLogs,
        ]);
    }
}
