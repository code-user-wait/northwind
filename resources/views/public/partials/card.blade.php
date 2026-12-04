@php
    $version = $article->publishedVersion;
    $category = $article->categories->first(fn ($item) => (bool) $item->pivot->is_primary)
        ?? $article->categories->first();
    $url = url('/'.$article->canonical_path);
@endphp

<article class="post-card">
    <a href="{{ $url }}" tabindex="-1" aria-hidden="true">
        <x-cover :article="$article" :version="$version" :category="$category" />
    </a>

    <div class="post-card__category">
        {{ $category?->name ?? 'Journal' }}
    </div>

    <h3><a href="{{ $url }}">{{ $version->title }}</a></h3>

    <p class="post-card__excerpt">
        {{ $version->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($version->body_html), 130) }}
    </p>

    <div class="post-card__meta">
        <time datetime="{{ $article->published_at?->toAtomString() }}">
            {{ $article->published_at?->timezone(config('blog.timezone'))->format('Y.m.d') }}
        </time>
        <span class="meta-dot" aria-hidden="true"></span>
        <span>{{ $article->readingMinutes() }} 分钟阅读</span>
    </div>
</article>