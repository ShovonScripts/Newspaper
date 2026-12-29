<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->with('parent')
            ->withCount('articles')
            ->orderByRaw('parent_id IS NOT NULL, parent_id ASC, nav_order ASC')
            ->get();

        return view('admin.categories.index', ['categories' => $categories]);
    }

    public function create(): View
    {
        $parents = Category::query()->whereNull('parent_id')->orderBy('nav_order')->get(['id', 'name_bn']);

        return view('admin.categories.form', [
            'category' => new Category(['is_active' => true, 'home_layout' => 'none', 'home_limit' => 4]),
            'parents' => $parents,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateCategory($request);
        $category = Category::create($data);
        ActivityLogger::log('category.created', "বিভাগ তৈরি: {$category->name_bn}", $category);

        return redirect()->route('admin.categories.index')->with('success', 'বিভাগ তৈরি হয়েছে।');
    }

    public function edit(Category $category): View
    {
        $parents = Category::query()
            ->whereNull('parent_id')
            ->where('id', '!=', $category->id)
            ->orderBy('nav_order')
            ->get(['id', 'name_bn']);

        return view('admin.categories.form', compact('category', 'parents'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validateCategory($request, $category);
        $category->update($data);
        ActivityLogger::log('category.updated', "বিভাগ আপডেট: {$category->name_bn}", $category);

        return redirect()->route('admin.categories.index')->with('success', 'বিভাগ আপডেট হয়েছে।');
    }

    public function toggle(Request $request, Category $category): RedirectResponse
    {
        $field = $request->validate([
            'field' => ['required', Rule::in(['is_active', 'show_in_nav'])],
        ])['field'];

        $category->update([$field => ! $category->{$field}]);
        ActivityLogger::log('category.toggled', "বিভাগ {$field} টগল: {$category->name_bn}", $category);

        return back()->with('success', 'বিভাগের অবস্থা আপডেট হয়েছে।');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->articles()->exists()) {
            return back()->with('error', 'এই বিভাগে সংবাদ রয়েছে, তাই এটি মুছে ফেলা যাবে না।');
        }

        $name = $category->name_bn;
        $category->delete();
        ActivityLogger::log('category.deleted', "বিভাগ মুছে ফেলা হয়েছে: {$name}");

        return redirect()->route('admin.categories.index')->with('success', 'বিভাগ মুছে ফেলা হয়েছে।');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCategory(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name_bn' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9-]+$/', Rule::unique('categories', 'slug')->ignore($category?->id)],
            'show_in_nav' => ['nullable', 'boolean'],
            'nav_order' => ['nullable', 'integer', 'min:0'],
            'home_layout' => ['required', Rule::in(['asymmetric_grid', 'four_col_row', 'two_col_sidebar', 'list_compact', 'none'])],
            'home_order' => ['nullable', 'integer', 'min:0'],
            'home_limit' => ['nullable', 'integer', 'between:1,16'],
            'is_active' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:300'],
        ]);

        $data['show_in_nav'] = $request->boolean('show_in_nav');
        $data['is_active'] = $request->boolean('is_active');
        $data['nav_order'] = (int) ($data['nav_order'] ?? 0);
        $data['home_order'] = (int) ($data['home_order'] ?? 0);
        $data['home_limit'] = (int) ($data['home_limit'] ?? 4);

        return $data;
    }
}
