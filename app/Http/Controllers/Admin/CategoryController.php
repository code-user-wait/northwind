<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\AuditLogger;
use App\Services\TermSlug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->withCount('articles')
            ->orderBy('position')
            ->orderBy('name')
            ->get();

        return view('admin.taxonomy.categories', compact('categories'));
    }

    public function store(Request $request, TermSlug $slugs, AuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request);

        $category = Category::create([
            'name' => $data['name'],
            'slug' => $slugs->make($data['name'], 'categories'),
            'description' => $data['description'] ?? null,
            'show_in_nav' => $request->boolean('show_in_nav'),
            'position' => $data['position'] ?? 0,
        ]);

        $audit->log($request->user(), 'category.created', $category);

        return back()->with('status', '分类已创建。');
    }

    public function update(Request $request, Category $category, AuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request);

        $category->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'show_in_nav' => $request->boolean('show_in_nav'),
            'position' => $data['position'] ?? 0,
        ]);

        $audit->log($request->user(), 'category.updated', $category);

        return back()->with('status', '分类已更新。');
    }

    public function destroy(Request $request, Category $category, AuditLogger $audit): RedirectResponse
    {
        if ($category->is_default) {
            return back()->with('error', '默认分类不能删除。');
        }

        if ($category->articles()->exists()) {
            return back()->with('error', '分类下还有文章，先移出文章再删除。');
        }

        $audit->log($request->user(), 'category.deleted', $category);
        $category->delete();

        return back()->with('status', '分类已删除。');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
    }
}
