<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Services\AuditLogger;
use App\Services\TermSlug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TagController extends Controller
{
    public function index(): View
    {
        $tags = Tag::query()
            ->withCount('articles')
            ->orderBy('name')
            ->get();

        return view('admin.taxonomy.tags', compact('tags'));
    }

    public function store(Request $request, TermSlug $slugs, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
        ]);

        $tag = Tag::create([
            'name' => $data['name'],
            'slug' => $slugs->make($data['name'], 'tags'),
        ]);

        $audit->log($request->user(), 'tag.created', $tag);

        return back()->with('status', '标签已创建。');
    }

    public function update(Request $request, Tag $tag, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
        ]);

        $tag->update(['name' => $data['name']]);
        $audit->log($request->user(), 'tag.updated', $tag);

        return back()->with('status', '标签已更新。');
    }

    public function destroy(Request $request, Tag $tag, AuditLogger $audit): RedirectResponse
    {
        if ($tag->articles()->exists()) {
            return back()->with('error', '标签下还有文章，先移出文章再删除。');
        }

        $audit->log($request->user(), 'tag.deleted', $tag);
        $tag->delete();

        return back()->with('status', '标签已删除。');
    }
}
