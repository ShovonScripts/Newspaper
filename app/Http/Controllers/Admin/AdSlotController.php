<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdSlot;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdSlotController extends Controller
{
    public function index(): View
    {
        $ads = AdSlot::query()->orderBy('slot_key')->get();

        return view('admin.ads.index', compact('ads'));
    }

    public function create(): View
    {
        return view('admin.ads.form', [
            'ad' => new AdSlot(['type' => 'image_banner', 'device' => 'all', 'is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateAd($request);
        if ($data['type'] === 'script' && ! $request->user()->hasRole('super_admin')) {
            abort(403, 'Only super_admin can create script-type ad slots.');
        }

        if ($request->hasFile('banner_image')) {
            $data['image_path'] = $this->storeBanner($request);
        }
        unset($data['banner_image']);

        $ad = AdSlot::create($data);
        ActivityLogger::log('ad.created', "বিজ্ঞাপন স্লট তৈরি: {$ad->slot_key}", $ad);

        return redirect()->route('admin.ads.index')->with('success', 'বিজ্ঞাপন স্লট তৈরি হয়েছে।');
    }

    public function edit(Request $request, AdSlot $ad): View
    {
        if ($ad->type === 'script' && ! $request->user()->hasRole('super_admin')) {
            abort(403, 'Only super_admin can edit script-type ad slots.');
        }

        return view('admin.ads.form', compact('ad'));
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
            $data['image_path'] = $this->storeBanner($request);
        }
        unset($data['banner_image']);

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

    public function destroy(Request $request, AdSlot $ad): RedirectResponse
    {
        if ($ad->type === 'script' && ! $request->user()->hasRole('super_admin')) {
            abort(403, 'Only super_admin can delete script-type ad slots.');
        }

        $key = $ad->slot_key;
        if ($ad->image_path) {
            Storage::disk('public')->delete($ad->image_path);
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
            'code_html' => ['nullable', 'string'],
            'banner_image' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp,gif'],
            'target_url' => ['nullable', 'url', 'max:500'],
            'device' => ['required', Rule::in(['all', 'desktop', 'mobile'])],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function storeBanner(Request $request): string
    {
        $file = $request->file('banner_image');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = Str::uuid()->toString().'.'.$ext;

        return (string) Storage::disk('public')->putFileAs('media/ads', $file, $filename);
    }
}
