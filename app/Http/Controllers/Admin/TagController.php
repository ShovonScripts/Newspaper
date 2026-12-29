<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TagController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if ($request->query('format') === 'json' || $request->expectsJson()) {
            $items = Tag::query()
                ->when($q !== '', fn ($query) => $query->where('name_bn', 'like', "%{$q}%")->orWhere('slug', 'like', "%{$q}%"))
                ->orderByDesc('is_trending')
                ->orderBy('name_bn')
                ->limit(25)
                ->get(['id', 'name_bn', 'slug', 'is_trending']);

            return response()->json(['items' => $items]);
        }

        $tags = Tag::query()
            ->withCount('articles')
            ->when($q !== '', fn ($query) => $query->where('name_bn', 'like', "%{$q}%")->orWhere('slug', 'like', "%{$q}%"))
            ->orderByDesc('is_trending')
            ->orderBy('trending_order')
            ->orderBy('name_bn')
            ->paginate(30)
            ->withQueryString();

        return view('admin.tags.index', compact('tags', 'q'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'name_bn' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:140', 'unique:tags,slug'],
            'is_trending' => ['nullable', 'boolean'],
            'trending_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $slug = ! empty($data['slug'])
            ? Str::slug($data['slug'])
            : (Str::slug($data['name_bn']) ?: 'tag-'.Str::lower(Str::random(6)));

        if (Tag::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $tag = Tag::create([
            'name_bn' => $data['name_bn'],
            'slug' => $slug,
            'is_trending' => $request->boolean('is_trending'),
            'trending_order' => (int) ($data['trending_order'] ?? 0),
        ]);

        ActivityLogger::log('tag.created', "নতুন ট্যাগ তৈরি: {$tag->name_bn}", $tag);

        if ($request->expectsJson()) {
            return response()->json($tag, 201);
        }

        return redirect()->route('admin.tags.index')->with('success', 'নতুন ট্যাগ তৈরি হয়েছে।');
    }

    public function update(Request $request, Tag $tag): RedirectResponse
    {
        $data = $request->validate([
            'name_bn' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:140', Rule::unique('tags', 'slug')->ignore($tag->id)],
            'is_trending' => ['nullable', 'boolean'],
            'trending_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $tag->update([
            'name_bn' => $data['name_bn'],
            'slug' => $data['slug'],
            'is_trending' => $request->boolean('is_trending'),
            'trending_order' => (int) ($data['trending_order'] ?? 0),
        ]);

        ActivityLogger::log('tag.updated', "ট্যাগ আপডেট: {$tag->name_bn}", $tag);

        return redirect()->route('admin.tags.index')->with('success', 'ট্যাগ আপডেট হয়েছে।');
    }

    public function toggleTrending(Tag $tag): RedirectResponse
    {
        $tag->update(['is_trending' => ! $tag->is_trending]);
        ActivityLogger::log('tag.toggled', "ট্রেন্ডিং টগল ({$tag->name_bn}): ".($tag->is_trending ? 'চালু' : 'বন্ধ'), $tag);

        return back()->with('success', 'ট্যাগের ট্রেন্ডিং অবস্থা আপডেট হয়েছে।');
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $name = $tag->name_bn;
        $tag->delete();
        ActivityLogger::log('tag.deleted', "ট্যাগ মুছে ফেলা হয়েছে: {$name}");

        return redirect()->route('admin.tags.index')->with('success', 'ট্যাগ মুছে ফেলা হয়েছে।');
    }
}
