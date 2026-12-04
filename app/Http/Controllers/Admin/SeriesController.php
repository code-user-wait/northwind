<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Series;
use App\Services\AuditLogger;
use App\Services\TermSlug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SeriesController extends Controller
{
    public function index(): View
    {
        $series = Series::query()
            ->withCount('articles')
            ->orderBy('position')
            ->orderBy('name')
            ->get();

        return view('admin.taxonomy.series', compact('series'));
    }

    public function store(Request $request, TermSlug $slugs, AuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request);

        $series = Series::create([
            'name' => $data['name'],
            'slug' => $slugs->make($data['name'], 'series'),
            'description' => $data['description'] ?? null,
            'position' => $data['position'] ?? 0,
        ]);

        $audit->log($request->user(), 'series.created', $series);

        return back()->with('status', '专栏已创建。');
    }

    public function update(Request $request, Series $series, AuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request);

        $series->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'position' => $data['position'] ?? 0,
        ]);

        $audit->log($request->user(), 'series.updated', $series);

        return back()->with('status', '专栏已更新。');
    }

    public function destroy(Request $request, Series $series, AuditLogger $audit): RedirectResponse
    {
        if ($series->articles()->exists()) {
            return back()->with('error', '专栏下还有文章，先移出文章再删除。');
        }

        $audit->log($request->user(), 'series.deleted', $series);
        $series->delete();

        return back()->with('status', '专栏已删除。');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:800'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
    }
}
