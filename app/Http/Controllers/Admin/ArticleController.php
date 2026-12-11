<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\StaleDraftException;
use App\Http\Controllers\Controller;
use App\Http\Requests\PublishRequest;
use App\Http\Requests\ScheduleRequest;
use App\Http\Requests\SaveDraftRequest;
use App\Models\Article;
use App\Models\ArticleDraft;
use App\Models\ArticleVersion;
use App\Models\AuditEvent;
use App\Models\Category;
use App\Models\Series;
use App\Models\Tag;
use App\Services\ArticlePublisher;
use App\Services\AuditLogger;
use App\Services\DraftWriter;
use App\Services\MarkdownRenderer;
use App\Services\MediaLibrary;
use App\Services\SlugService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ArticleController extends Controller
{
    public function index(): View
    {
        $user = request()->user();

        $articles = Article::query()
            ->when(! $user->isAdmin(), fn ($query) => $query->ownedBy($user))
            ->with(['author', 'draft', 'publishedVersion'])
            ->latest('updated_at')
            ->paginate(12);

        $audits = AuditEvent::query()
            ->when(! $user->isAdmin(), fn ($query) => $query->where('actor_id', $user->id))
            ->with('actor')
            ->latest('id')
            ->limit(8)
            ->get();

        return view('admin.articles.index', compact('articles', 'audits'));
    }

    public function create(): View
    {
        $article = new Article;
        $draft = new ArticleDraft([
            'title' => '',
            'excerpt' => '',
            'body_markdown' => '',
            'revision' => 1,
        ]);

        $defaultCategory = Category::query()->where('is_default', true)->first();

        return view('admin.articles.edit', [
            'article' => $article,
            'draft' => $draft,
            'isNew' => true,
            'categories' => Category::query()->orderBy('position')->orderBy('name')->get(),
            'tags' => Tag::query()->orderBy('name')->get(),
            'seriesList' => Series::query()->orderBy('position')->orderBy('name')->get(),
            'selectedCategories' => collect($defaultCategory?->id ? [$defaultCategory->id] : []),
            'selectedTags' => collect(),
            'primaryCategoryId' => $defaultCategory?->id,
        ]);
    }

    public function store(Request $request, SlugService $slugs, AuditLogger $audit, MediaLibrary $mediaLibrary): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:191'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'cover_image' => ['nullable', 'string', 'max:2048', 'regex:/^(https?:\/\/|\/(?!\/)).+$/i'],
            'featured_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'body_markdown' => ['nullable', 'string', 'max:200000'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', 'exists:categories,id'],
            'primary_category' => ['nullable', 'integer', 'exists:categories,id'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'exists:tags,id'],
            'series_id' => ['nullable', 'integer', 'exists:series,id'],
            'series_position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'comments_enabled' => ['nullable', 'boolean'],
            'visibility' => ['nullable', 'in:public,unlisted,password,private'],
            'access_password' => ['nullable', 'string', 'min:6', 'max:72'],
            'clear_password' => ['nullable', 'boolean'],
        ]);

        $article = DB::transaction(function () use ($request, $data, $slugs, $audit, $mediaLibrary) {
            $title = trim((string) ($data['title'] ?? ''));

            $slugSource = trim((string) ($data['slug'] ?? '')) ?: $title;

            $article = Article::create([
                'author_id' => $request->user()->id,
                'slug' => $slugs->make($slugSource),
                'version_counter' => 0,
            ]);

            $article->draft()->create([
                'title' => $title,
                'excerpt' => $data['excerpt'] ?? null,
                'cover_image' => $data['cover_image'] ?? null,
                'featured_media_id' => $data['featured_media_id'] ?? null,
                'body_markdown' => $data['body_markdown'] ?? '',
                'revision' => 1,
                'updated_by' => $request->user()->id,
            ]);

            if (! $request->has('categories')) {
                $default = Category::query()->where('is_default', true)->first();

                if ($default) {
                    $request->merge([
                        'categories' => [$default->id],
                        'primary_category' => $default->id,
                    ]);
                }
            }

            $this->syncMeta($article, $request);
            $mediaLibrary->syncDraft($article->draft()->firstOrFail());

            $audit->log($request->user(), 'article.created', $article);

            return $article;
        });

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('status', '草稿已创建。');
    }

    public function edit(Article $article): View
    {
        $this->authorizeArticle('update', $article);

        $draft = $article->draft()->firstOrCreate([], [
            'title' => '',
            'excerpt' => '',
            'body_markdown' => '',
            'revision' => 1,
        ]);

        $article->load(['publishedVersion', 'categories', 'tags', 'series']);

        return view('admin.articles.edit', [
            'article' => $article,
            'draft' => $draft,
            'isNew' => false,
            'categories' => Category::query()->orderBy('position')->orderBy('name')->get(),
            'tags' => Tag::query()->orderBy('name')->get(),
            'seriesList' => Series::query()->orderBy('position')->orderBy('name')->get(),
            'selectedCategories' => $article->categories->pluck('id'),
            'selectedTags' => $article->tags->pluck('id'),
            'primaryCategoryId' => $article->categories->first(fn ($category) => (bool) $category->pivot->is_primary)?->id,
            'previewTokens' => $article->previewTokens()->active()->with('version')->latest('id')->get(),
            'previewVersions' => $article->versions()->latest('version_no')->get(),
        ]);
    }

    public function updateDraft(SaveDraftRequest $request, Article $article, DraftWriter $writer, SlugService $slugs, MediaLibrary $mediaLibrary): JsonResponse|RedirectResponse
    {
        $this->authorizeArticle('update', $article);

        if (! $article->isPublished() && $request->filled('slug')) {
            $article->forceFill(['slug' => $slugs->make((string) $request->input('slug'), $article->id)])->save();
        }

        $draft = $article->draft()->firstOrFail();

        try {
            $revision = $writer->save(
                $draft,
                $request->integer('base_revision'),
                $request->only(['title', 'excerpt', 'cover_image', 'featured_media_id', 'body_markdown']),
                $request->user(),
            );
        } catch (StaleDraftException $exception) {
            return $this->conflict($request, $exception->draft);
        }

        if ($request->hasAny(['categories', 'primary_category', 'tags', 'series_id', 'comments_enabled', 'visibility', 'access_password', 'clear_password'])) {
            $this->syncMeta($article, $request);
        }

        $draft->refresh();
        $mediaLibrary->syncDraft($draft);

        if ($request->expectsJson()) {
            return response()->json([
                'revision' => $revision,
                'slug' => $article->slug,
                'saved_at' => $draft->updated_at?->toIso8601String(),
            ]);
        }

        return back()->with('status', '草稿已保存。');
    }

    public function preview(Article $article, MarkdownRenderer $renderer): Response
    {
        $this->authorizeArticle('preview', $article);

        $draft = $article->draft()->firstOrFail();

        return response()
            ->view('admin.articles.preview', [
                'article' => $article,
                'draft' => $draft,
                'html' => $renderer->render($draft->body_markdown),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    public function publish(PublishRequest $request, Article $article, ArticlePublisher $publisher, DraftWriter $writer, SlugService $slugs): JsonResponse|RedirectResponse
    {
        $this->authorizeArticle('publish', $article);

        if (! $article->isPublished() && $request->filled('slug')) {
            $article->forceFill(['slug' => $slugs->make((string) $request->input('slug'), $article->id)])->save();
        }

        $baseRevision = $request->integer('base_revision');

        if ($request->hasAny(['title', 'excerpt', 'body_markdown', 'featured_media_id'])) {
            try {
                $baseRevision = $writer->saveIfChanged(
                    $article->draft()->firstOrFail(),
                    $baseRevision,
                    $request->only(['title', 'excerpt', 'cover_image', 'featured_media_id', 'body_markdown']),
                    $request->user(),
                );
            } catch (StaleDraftException $exception) {
                return $this->conflict($request, $exception->draft);
            }
        }

        if ($request->hasAny(['categories', 'primary_category', 'tags', 'series_id', 'comments_enabled', 'visibility', 'access_password', 'clear_password'])) {
            $this->syncMeta($article, $request);
        }

        try {
            $version = $publisher->publish(
                $article,
                $baseRevision,
                $request->user(),
                (string) $request->input('note', ''),
            );
        } catch (StaleDraftException $exception) {
            return $this->conflict($request, $exception->draft);
        }

        $article->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'version' => $version->version_no,
                'url' => $article->publicUrl(),
            ]);
        }

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('status', $article->publicUrl()
                ? '已发布。公开地址：'.$article->publicUrl()
                : '已发布。');
    }

    public function unpublish(Request $request, Article $article, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeArticle('unpublish', $article);

        abort_unless($article->isPublished(), 404);

        $article->forceFill(['is_public' => false])->save();

        $audit->log($request->user(), 'article.unpublished', $article, [
            'version_id' => $article->published_version_id,
        ]);

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('status', '已撤下。读者打开原链接会看到 404，重新发布即可恢复。');
    }

    public function schedule(ScheduleRequest $request, Article $article, ArticlePublisher $publisher, DraftWriter $writer, SlugService $slugs): RedirectResponse
    {
        $this->authorizeArticle('schedule', $article);

        // The form sends a wall-clock time in the site timezone; the database
        // stores UTC. Without ->utc() Eloquent writes the local wall time and
        // reads it back as UTC, which shifts the release by the offset.
        $publishAt = CarbonImmutable::parse(
            (string) $request->input('publish_at'),
            config('blog.timezone'),
        )->utc();

        if ($publishAt->isPast()) {
            throw ValidationException::withMessages([
                'publish_at' => '预约时间必须晚于现在。',
            ]);
        }

        if (! $article->isPublished() && $request->filled('slug')) {
            $article->forceFill(['slug' => $slugs->make((string) $request->input('slug'), $article->id)])->save();
        }

        $baseRevision = $request->integer('base_revision');

        if ($request->hasAny(['title', 'excerpt', 'body_markdown', 'featured_media_id'])) {
            try {
                $baseRevision = $writer->saveIfChanged(
                    $article->draft()->firstOrFail(),
                    $baseRevision,
                    $request->only(['title', 'excerpt', 'cover_image', 'featured_media_id', 'body_markdown']),
                    $request->user(),
                );
            } catch (StaleDraftException $exception) {
                return $this->conflict($request, $exception->draft);
            }
        }

        if ($request->hasAny(['categories', 'primary_category', 'tags', 'series_id', 'comments_enabled', 'visibility', 'access_password', 'clear_password'])) {
            $this->syncMeta($article, $request);
        }

        try {
            $version = $publisher->schedule(
                $article,
                $baseRevision,
                $publishAt,
                $request->user(),
                (string) $request->input('note', ''),
            );
        } catch (StaleDraftException $exception) {
            return $this->conflict($request, $exception->draft);
        }

        $article->refresh();

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('status', '已预约 v'.$version->version_no.'，将于 '
                .$publishAt->timezone(config('blog.timezone'))->format('Y-m-d H:i').' 自动发布。');
    }

    public function cancelSchedule(Request $request, Article $article, ArticlePublisher $publisher): RedirectResponse
    {
        $this->authorizeArticle('schedule', $article);

        $cancelled = $publisher->cancelSchedule($article, $request->user());

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('status', $cancelled ? '已取消预约。' : '这篇文章没有待发布的预约。');
    }

    public function versions(Article $article): View
    {
        $this->authorizeArticle('update', $article);

        $versions = $article->versions()
            ->with('creator')
            ->latest('version_no')
            ->get();

        return view('admin.articles.versions', compact('article', 'versions'));
    }

    public function restoreVersion(Request $request, Article $article, ArticleVersion $version, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeArticle('restore', $article);

        abort_unless($version->article_id === $article->id, 404);

        $draft = $article->draft()->firstOrFail();

        $draft->forceFill([
            'title' => $version->title,
            'excerpt' => $version->excerpt,
            'cover_image' => $version->cover_image,
            'body_markdown' => $version->body_markdown,
            'revision' => $draft->revision + 1,
            'updated_by' => $request->user()->id,
        ])->save();

        $audit->log($request->user(), 'article.version_restored', $article, [
            'version_id' => $version->id,
            'version_no' => $version->version_no,
        ]);

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('status', '已把 v'.$version->version_no.' 复制到工作草稿；线上版本未变。');
    }

    private function syncMeta(Article $article, Request $request): void
    {
        if ($request->has('categories') || $request->has('primary_category')) {
            $categoryIds = collect($request->input('categories', []))
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique()
                ->values();

            $primary = (int) $request->input('primary_category', 0);

            if ($primary && ! $categoryIds->contains($primary)) {
                $categoryIds->push($primary);
            }

            if ($categoryIds->isEmpty()) {
                $default = Category::query()->where('is_default', true)->first();

                if ($default) {
                    $categoryIds->push($default->id);
                    $primary = $default->id;
                }
            }

            if ($primary === 0 || ! $categoryIds->contains($primary)) {
                $primary = (int) $categoryIds->first();
            }

            $sync = $categoryIds
                ->mapWithKeys(fn ($id) => [$id => ['is_primary' => (int) $id === $primary]])
                ->all();

            $article->categories()->sync($sync);
        }

        if ($request->has('tags')) {
            $tagIds = collect($request->input('tags', []))
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique()
                ->values()
                ->all();

            $article->tags()->sync($tagIds);
        }

        $updates = [];

        if ($request->has('visibility')) {
            $visibility = (string) $request->input('visibility', 'public');

            if (! in_array($visibility, ['public', 'unlisted', 'password', 'private'], true)) {
                throw ValidationException::withMessages(['visibility' => '无效的可见性。']);
            }

            $updates['visibility'] = $visibility;

            if ($visibility !== 'password') {
                $updates['access_password_hash'] = null;
            }
        }

        if ($request->filled('access_password')) {
            $updates['access_password_hash'] = Hash::make((string) $request->input('access_password'));
        }

        if ($request->boolean('clear_password')) {
            $updates['access_password_hash'] = null;
        }

        $resultingVisibility = $updates['visibility'] ?? ($article->visibility ?? 'public');
        $resultingHash = array_key_exists('access_password_hash', $updates)
            ? $updates['access_password_hash']
            : $article->access_password_hash;

        if ($resultingVisibility === 'password' && ! $resultingHash) {
            throw ValidationException::withMessages(['access_password' => '密码保护文章需要设置至少 6 位密码。']);
        }

        if ($request->has('series_id')) {
            $seriesId = $request->input('series_id');
            $seriesPosition = $request->input('series_position');

            $updates['series_id'] = $seriesId ?: null;
            $updates['series_position'] = $seriesId && $seriesPosition !== null && $seriesPosition !== ''
                ? (int) $seriesPosition
                : null;
        }

        if ($request->has('comments_enabled')) {
            $updates['comments_enabled'] = $request->boolean('comments_enabled');
        }

        if ($updates !== []) {
            $article->forceFill($updates)->save();
        }
    }

    private function conflict(Request $request, ArticleDraft $draft): JsonResponse|RedirectResponse
    {
        $payload = [
            'message' => '草稿已在另一个窗口更新，请刷新后再保存。',
            'revision' => $draft->revision,
            'saved_at' => $draft->updated_at?->toIso8601String(),
        ];

        if ($request->expectsJson()) {
            return response()->json($payload, 409);
        }

        return back()
            ->withErrors(['conflict' => $payload['message']])
            ->withInput();
    }
}
