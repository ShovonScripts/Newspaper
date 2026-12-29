<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdSlot;
use App\Models\Category;
use App\Support\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdSlotController extends Controller
{
    private const FORMATS = [
        'leaderboard',
        'billboard',
        'sidebar_rect',
        'inline_banner',
        'sticky_bottom',
        'popup_modal',
        'native_card',
    ];

    public function index(Request $request): View
    {
        $format = trim((string) $request->query('format', ''));
        $q = trim((string) $request->query('q', ''));

        $allAds = AdSlot::query()->get(['is_active', 'impressions_count', 'clicks_count', 'format']);
        $totalImpressions = (int) $allAds->sum('impressions_count');
        $totalClicks = (int) $allAds->sum('clicks_count');

        $stats = [
            'total' => $allAds->count(),
            'active' => $allAds->where('is_active', true)->count(),
            'impressions' => $totalImpressions,
            'clicks' => $totalClicks,
            'avg_ctr' => $totalImpressions > 0 ? round(($totalClicks / $totalImpressions) * 100, 2) : 0.0,
        ];

        $ads = AdSlot::query()
            ->with('category:id,name_bn')
            ->when(in_array($format, self::FORMATS, true), fn ($query) => $query->where('format', $format))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q): void {
                $sub->where('label', 'like', "%{$q}%")
                    ->orWhere('slot_key', 'like', "%{$q}%")
                    ->orWhere('sponsor_name', 'like', "%{$q}%");
            }))
            ->orderBy('priority')
            ->orderBy('slot_key')
            ->get();

        $formats = self::FORMATS;

        return view('admin.ads.index', compact('ads', 'stats', 'formats', 'format', 'q'));
    }

    public function create(): View
    {
        $positions = config('news.ad_positions', []);
        $categories = Category::query()->whereNull('parent_id')->orderBy('nav_order')->get(['id', 'name_bn']);
        $formats = self::FORMATS;

        return view('admin.ads.form', [
            'ad' => new AdSlot([
                'type' => 'image_banner',
                'format' => 'leaderboard',
                'device' => 'all',
                'priority' => 10,
                'is_dismissible' => true,
                'is_active' => true,
            ]),
            'positions' => $positions,
            'categories' => $categories,
            'formats' => $formats,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateAd($request);
        if ($data['type'] === 'script' && ! $request->user()->hasRole('super_admin')) {
            abort(403, 'Only super_admin can create script-type ad slots.');
        }

        if ($request->hasFile('banner_image')) {
            $data['image_path'] = $this->storeBanner($request, 'banner_image');
        }
        if ($request->hasFile('mobile_image')) {
            $data['mobile_image_path'] = $this->storeBanner($request, 'mobile_image');
        }
        unset($data['banner_image'], $data['mobile_image']);

        $ad = AdSlot::create($data);
        ActivityLogger::log('ad.created', "বিজ্ঞাপন স্লট তৈরি: {$ad->slot_key}", $ad);

        return redirect()->route('admin.ads.index')->with('success', 'বিজ্ঞাপন স্লট তৈরি হয়েছে।');
    }

    public function edit(Request $request, AdSlot $ad): View
    {
        if ($ad->type === 'script' && ! $request->user()->hasRole('super_admin')) {
            abort(403, 'Only super_admin can edit script-type ad slots.');
        }

        $positions = config('news.ad_positions', []);
        $categories = Category::query()->whereNull('parent_id')->orderBy('nav_order')->get(['id', 'name_bn']);
        $formats = self::FORMATS;

        return view('admin.ads.form', compact('ad', 'positions', 'categories', 'formats'));
    }

    public function update(Request $request, AdSlot $ad): RedirectResponse
    {
        if ($ad->type === 'script' && ! $request->user()->hasRole('super_admin')) {
            abort(403, 'Only super_admin can edit script-type ad slots.');
        }

        $data = $this->validateAd($request, $ad);
        if ($data['type'] === 'script' && ! $request->user()->hasRole('super_admin')) {
            abort(403, 'Only super_admin can save script-type ad slots.');
        }

        if ($request->hasFile('banner_image')) {
            if ($ad->image_path) {
                Storage::disk('public')->delete($ad->image_path);
            }
            $data['image_path'] = $this->storeBanner($request, 'banner_image');
        }
        if ($request->hasFile('mobile_image')) {
            if ($ad->mobile_image_path) {
                Storage::disk('public')->delete($ad->mobile_image_path);
            }
            $data['mobile_image_path'] = $this->storeBanner($request, 'mobile_image');
        }
        unset($data['banner_image'], $data['mobile_image']);

        $ad->update($data);
        ActivityLogger::log('ad.updated', "বিজ্ঞাপন স্লট আপডেট: {$ad->slot_key}", $ad);

        return redirect()->route('admin.ads.index')->with('success', 'বিজ্ঞাপন স্লট আপডেট হয়েছে।');
    }

    public function toggle(Request $request, AdSlot $ad): RedirectResponse
    {
        if ($ad->type === 'script' && ! $request->user()->hasRole('super_admin')) {
            abort(403, 'Only super_admin can toggle script-type ad slots.');
        }

        $ad->update(['is_active' => ! $ad->is_active]);
        ActivityLogger::log('ad.toggled', "বিজ্ঞাপন স্লট টগল ({$ad->slot_key}): ".($ad->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়'), $ad);

        return back()->with('success', 'বিজ্ঞাপন স্লটের অবস্থা আপডেট হয়েছে।');
    }

    public function resetStats(Request $request, AdSlot $ad): RedirectResponse
    {
        if ($ad->type === 'script' && ! $request->user()->hasRole('super_admin')) {
            abort(403, 'Only super_admin can reset script-type ad stats.');
        }

        $ad->update(['impressions_count' => 0, 'clicks_count' => 0]);
        ActivityLogger::log('ad.stats_reset', "বিজ্ঞাপন পরিসংখ্যান রিসেট: {$ad->slot_key}", $ad);

        return back()->with('success', 'বিজ্ঞাপনের ইমপ্রেশন ও ক্লিক পরিসংখ্যান রিসেট হয়েছে।');
    }

    public function destroy(Request $request, AdSlot $ad): RedirectResponse
    {
        if ($ad->type === 'script' && ! $request->user()->hasRole('super_admin')) {
            abort(403, 'Only super_admin can delete script-type ad slots.');
        }

        $key = $ad->slot_key;
        if ($ad->image_path) {
            Storage::disk('public')->delete($ad->image_path);
        }
        if ($ad->mobile_image_path) {
            Storage::disk('public')->delete($ad->mobile_image_path);
        }
        $ad->delete();
        ActivityLogger::log('ad.deleted', "বিজ্ঞাপন স্লট মুছে ফেলা হয়েছে: {$key}");

        return redirect()->route('admin.ads.index')->with('success', 'বিজ্ঞাপন স্লট মুছে ফেলা হয়েছে।');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAd(Request $request, ?AdSlot $ad = null): array
    {
        $data = $request->validate([
            'slot_key' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9_]+$/', Rule::unique('ad_slots', 'slot_key')->ignore($ad?->id)],
            'label' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['image_banner', 'script'])],
            'format' => ['nullable', Rule::in(self::FORMATS)],
            'code_html' => ['nullable', 'string'],
            'banner_image' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp,gif'],
            'mobile_image' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp,gif'],
            'sponsor_name' => ['nullable', 'string', 'max:120'],
            'headline' => ['nullable', 'string', 'max:220'],
            'cta_text' => ['nullable', 'string', 'max:60'],
            'target_url' => ['nullable', 'url', 'max:500'],
            'device' => ['required', Rule::in(['all', 'desktop', 'mobile'])],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_dismissible' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['format'] = $data['format'] ?? ($ad?->format ?: 'leaderboard');
        $data['priority'] = isset($data['priority']) ? (int) $data['priority'] : 10;
        $data['is_active'] = $request->boolean('is_active');
        $data['is_dismissible'] = $request->boolean('is_dismissible');
        $data['starts_at'] = ! empty($data['starts_at'])
            ? Carbon::parse($data['starts_at'], 'Asia/Dhaka')->utc()
            : null;
        $data['ends_at'] = ! empty($data['ends_at'])
            ? Carbon::parse($data['ends_at'], 'Asia/Dhaka')->utc()
            : null;

        return $data;
    }

    private function storeBanner(Request $request, string $field): string
    {
        $file = $request->file($field);
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $realMime = $finfo ? (string) finfo_file($finfo, $file->getRealPath()) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $ext = match ($realMime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => null,
        };

        if ($ext === null) {
            throw ValidationException::withMessages([
                $field => ['শুধুমাত্র বৈধ JPG, PNG, WebP অথবা GIF ছবি আপলোড করা যাবে।'],
            ]);
        }

        $filename = Str::uuid()->toString().'.'.$ext;

        return (string) Storage::disk('public')->putFileAs('media/ads', $file, $filename);
    }
}
