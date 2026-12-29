<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\ActivityLogger;
use App\Support\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer
    ) {}

    public function index(): View
    {
        $pages = Page::query()->orderBy('id')->get();

        return view('admin.pages.index', compact('pages'));
    }

    public function create(): View
    {
        return view('admin.pages.form', [
            'page' => new Page(['is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePage($request);
        $allowTrusted = ($request->user()?->hasRole('super_admin') ?? false) && $request->boolean('allow_trusted_code');
        $data['body_html'] = $this->sanitizer->clean($data['body_html'], $allowTrusted);
        $page = Page::create($data);
        ActivityLogger::log('page.created', "পেজ তৈরি: {$page->title_bn}", $page);

        return redirect()->route('admin.pages.index')->with('success', 'পেজ তৈরি হয়েছে।');
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.form', compact('page'));
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $data = $this->validatePage($request, $page);
        $allowTrusted = ($request->user()?->hasRole('super_admin') ?? false) && $request->boolean('allow_trusted_code');
        $data['body_html'] = $this->sanitizer->clean($data['body_html'], $allowTrusted);
        $page->update($data);
        ActivityLogger::log('page.updated', "পেজ আপডেট: {$page->title_bn}", $page);

        return redirect()->route('admin.pages.index')->with('success', 'পেজ আপডেট হয়েছে।');
    }

    public function toggle(Page $page): RedirectResponse
    {
        $page->update(['is_active' => ! $page->is_active]);
        ActivityLogger::log('page.toggled', "পেজ অবস্থা পরিবর্তন: {$page->title_bn}", $page);

        return back()->with('success', 'পেজের অবস্থা আপডেট হয়েছে।');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $title = $page->title_bn;
        $page->delete();
        ActivityLogger::log('page.deleted', "পেজ মুছে ফেলা হয়েছে: {$title}");

        return redirect()->route('admin.pages.index')->with('success', 'পেজ মুছে ফেলা হয়েছে।');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePage(Request $request, ?Page $page = null): array
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9-]+$/', Rule::unique('pages', 'slug')->ignore($page?->id)],
            'title_bn' => ['required', 'string', 'max:180'],
            'body_html' => ['required', 'string'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
