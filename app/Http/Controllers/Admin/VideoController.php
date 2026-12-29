<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Video;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VideoController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $videos = Video::query()
            ->with('category')
            ->when($q !== '', fn ($query) => $query->where('title', 'like', "%{$q}%"))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.videos.index', compact('videos', 'q'));
    }

    public function create(): View
    {
        $categories = Category::query()->whereNull('parent_id')->orderBy('nav_order')->get(['id', 'name_bn']);

        return view('admin.videos.form', [
            'video' => new Video(['status' => 'published']),
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateVideo($request);
        $video = Video::create($data);
        ActivityLogger::log('video.created', "ভিডিও যুক্ত: {$video->title}", $video);

        return redirect()->route('admin.videos.index')->with('success', 'ভিডিও যুক্ত হয়েছে।');
    }

    public function edit(Video $video): View
    {
        $categories = Category::query()->whereNull('parent_id')->orderBy('nav_order')->get(['id', 'name_bn']);

        return view('admin.videos.form', compact('video', 'categories'));
    }

    public function update(Request $request, Video $video): RedirectResponse
    {
        $data = $this->validateVideo($request);
        $video->update($data);
        ActivityLogger::log('video.updated', "ভিডিও আপডেট: {$video->title}", $video);

        return redirect()->route('admin.videos.index')->with('success', 'ভিডিও আপডেট হয়েছে।');
    }

    public function toggle(Request $request, Video $video): RedirectResponse
    {
        $field = $request->validate([
            'field' => ['required', Rule::in(['is_featured', 'status'])],
        ])['field'];

        if ($field === 'status') {
            $video->update(['status' => $video->status === 'published' ? 'draft' : 'published']);
        } else {
            $video->update(['is_featured' => ! $video->is_featured]);
        }

        ActivityLogger::log('video.toggled', "ভিডিও {$field} টগল: {$video->title}", $video);

        return back()->with('success', 'ভিডিওর অবস্থা আপডেট হয়েছে।');
    }

    public function destroy(Video $video): RedirectResponse
    {
        $title = $video->title;
        $video->delete();
        ActivityLogger::log('video.deleted', "ভিডিও মুছে ফেলা হয়েছে: {$title}");

        return redirect()->route('admin.videos.index')->with('success', 'ভিডিও মুছে ফেলা হয়েছে।');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateVideo(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:250'],
            'youtube_id' => ['required', 'string', 'max:255'],
            'thumbnail_url' => ['nullable', 'url', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'is_featured' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['draft', 'published'])],
        ]);

        if (preg_match('/(?:v=|youtu\.be\/|embed\/)([A-Za-z0-9_-]{11})/', $data['youtube_id'], $m)) {
            $data['youtube_id'] = $m[1];
        }

        $data['is_featured'] = $request->boolean('is_featured');
        $data['published_at'] = now('UTC');

        return $data;
    }
}
