@extends('layouts.app')

@section('title', $version->title.' · '.config('app.name'))
@section('description', $version->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($version->body_html), 150))

@push('head')
    <link rel="canonical" href="{{ url('/'.$article->canonical_path) }}">
    @if ($article->visibility !== 'public')
        <meta name="robots" content="noindex, nofollow">
    @endif
@endpush

@section('content')
    <div class="reading-progress" id="reading-progress" aria-hidden="true"></div>

    <article>
        <header class="container article-hero">
            <div>
                <div class="eyebrow">
                    @if ($primaryCategory)
                        <a href="{{ route('category.show', $primaryCategory) }}" style="text-decoration: none;">{{ $primaryCategory->name }}</a>
                    @else
                        Journal
                    @endif
                </div>

                <h1>{{ $version->title }}</h1>

                @if ($version->excerpt)
                    <p class="article-hero__dek">{{ $version->excerpt }}</p>
                @endif

                <div class="article-meta">
                    <span>By <strong>{{ $article->author?->name ?? '编辑部' }}</strong></span>
                    <span class="meta-dot" aria-hidden="true"></span>
                    <time datetime="{{ $article->first_published_at?->toAtomString() }}">
                        首次发布 {{ $article->first_published_at?->timezone(config('blog.timezone'))->format('Y 年 n 月 j 日') }}
                    </time>
                    @if ($article->published_at && $article->first_published_at && ! $article->published_at->equalTo($article->first_published_at))
                        <span class="meta-dot" aria-hidden="true"></span>
                        <span>最后更新 {{ $article->published_at->timezone(config('blog.timezone'))->format('Y 年 n 月 j 日') }}</span>
                    @endif
                    <span class="meta-dot" aria-hidden="true"></span>
                    <span>{{ $article->readingMinutes() }} 分钟阅读</span>
                </div>

                @if ($updates->isNotEmpty())
                    @php($latestUpdate = $updates->first())
                    <p class="article-update">
                        <span class="article-update__label">最近更新</span>
                        <span>{{ $latestUpdate->note }}</span>
                        <time datetime="{{ $latestUpdate->created_at?->toAtomString() }}">
                            {{ $latestUpdate->created_at?->timezone(config('blog.timezone'))->format('Y-m-d') }}
                        </time>
                    </p>

                    @if ($updates->count() > 1)
                        <details class="article-updates">
                            <summary>全部更新记录（{{ $updates->count() }} 次）</summary>
                            <ol>
                                @foreach ($updates as $update)
                                    <li>
                                        <time datetime="{{ $update->created_at?->toAtomString() }}">
                                            {{ $update->created_at?->timezone(config('blog.timezone'))->format('Y-m-d') }}
                                        </time>
                                        <span>{{ $update->note }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        </details>
                    @endif
                @endif
            </div>

            <x-cover :article="$article" :version="$version" :category="$primaryCategory" :hero="true" />
        </header>

        <div class="container article-shell">
            <div>
                <div class="article-body" id="article-body">
                    {!! $content['html'] !!}
                </div>

                @if ($article->tags->isNotEmpty())
                    <div class="article-tags" aria-label="文章标签">
                        @foreach ($article->tags as $tag)
                            <a class="chip" href="{{ route('tag.show', $tag) }}">
                                <x-icon name="tag" :size="13" /> {{ $tag->name }}
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($article->series)
                    <section class="series-nav" aria-label="专栏导航">
                        <div class="series-nav__head">
                            <div>
                                <div class="eyebrow" style="margin-bottom: 6px;">Series</div>
                                <h2><a href="{{ route('series.show', $article->series) }}" style="text-decoration: none;">{{ $article->series->name }}</a></h2>
                            </div>
                            @if ($seriesPosition)
                                <span>第 {{ $seriesPosition }} / {{ $seriesArticles->count() }} 篇</span>
                            @endif
                        </div>

                        <ol class="series-nav__list">
                            @foreach ($seriesArticles as $index => $seriesArticle)
                                <li>
                                    <a href="{{ url('/'.$seriesArticle->canonical_path) }}"
                                       @if ($seriesArticle->id === $article->id) aria-current="page" @endif>
                                        <span class="series-nav__index">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                        <span>{{ $seriesArticle->publishedVersion?->title }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ol>

                        @if ($seriesPrevious || $seriesNext)
                            <div class="series-pager">
                                <div>
                                    @if ($seriesPrevious)
                                        <a href="{{ url('/'.$seriesPrevious->canonical_path) }}">
                                            <x-icon name="arrow-left" :size="13" /> 上一篇
                                            <strong>{{ $seriesPrevious->publishedVersion?->title }}</strong>
                                        </a>
                                    @endif
                                </div>
                                <div style="text-align: right;">
                                    @if ($seriesNext)
                                        <a href="{{ url('/'.$seriesNext->canonical_path) }}">
                                            下一篇 <x-icon name="arrow-right" :size="13" />
                                            <strong>{{ $seriesNext->publishedVersion?->title }}</strong>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </section>
                @endif
            </div>

            <aside class="article-side" aria-label="文章侧栏">
                @if (! empty($content['headings']))
                    <div class="side-card">
                        <h2>本文目录</h2>
                        <ul class="toc">
                            @foreach ($content['headings'] as $heading)
                                <li class="{{ $heading['level'] === 3 ? 'toc--3' : '' }}">
                                    <a href="#{{ $heading['id'] }}">{{ $heading['text'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="side-card">
                    <h2>作者</h2>
                    <div class="author-card">
                        <div class="author-card__avatar">{{ mb_substr($article->author?->name ?? 'N', 0, 1) }}</div>
                        <div>
                            <strong>{{ $article->author?->name ?? '编辑部' }}</strong>
                            <span>写作者 · {{ config('app.name') }}</span>
                        </div>
                    </div>
                </div>

                @if ($article->series)
                    <div class="side-card">
                        <h2>所属专栏</h2>
                        <a class="text-link" href="{{ route('series.show', $article->series) }}">
                            {{ $article->series->name }} <x-icon name="arrow-up-right" :size="13" />
                        </a>
                        <p class="small muted" style="margin: 8px 0 0;">{{ $article->series->publishedArticles()->count() }} 篇文章，按顺序阅读。</p>
                    </div>
                @endif
            </aside>
        </div>
    </article>

    @if ($related->isNotEmpty())
        <section class="container section related-section">
            <div class="section-head">
                <div>
                    <div class="eyebrow">Keep reading</div>
                    <h2>相关文章</h2>
                </div>
                <a class="text-link" href="{{ route('home') }}">回到首页 <x-icon name="arrow-right" :size="14" /></a>
            </div>
            <div class="post-grid">
                @foreach ($related as $relatedArticle)
                    @include('public.partials.card', ['article' => $relatedArticle])
                @endforeach
            </div>
        </section>
    @endif

    @if ($article->comments_enabled)
        <section class="container comments" id="comments">
            <h2>评论 <span class="muted" style="font-size: 1rem; font-family: var(--font-sans);">{{ $comments->count() }}</span></h2>
            <p class="comments__intro">评论会先进入审核队列，通过后显示。请保持友善。</p>

            @if ($comments->isEmpty())
                <p class="muted small">还没有评论，来写第一条。</p>
            @else
                <div class="comment-list">
                    @foreach ($comments as $comment)
                        <article class="comment">
                            <div class="comment__head">
                                <strong>{{ $comment->author_name }}</strong>
                                <time datetime="{{ $comment->created_at?->toAtomString() }}">
                                    {{ $comment->created_at?->timezone(config('blog.timezone'))->format('Y.m.d H:i') }}
                                </time>
                            </div>
                            <p class="comment__body">{{ $comment->body }}</p>
                        </article>
                    @endforeach
                </div>
            @endif

            <form class="comment-form" method="POST" action="{{ route('comments.store', $article) }}">
                @csrf

                <h3>写下你的想法</h3>

                @if ($errors->any())
                    <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
                @endif

                <div class="form-row">
                    <div class="form-field">
                        <label for="comment-name">昵称</label>
                        <input id="comment-name" type="text" name="author_name" value="{{ old('author_name') }}" required maxlength="80" autocomplete="name">
                    </div>
                    <div class="form-field">
                        <label for="comment-email">邮箱 <span class="muted" style="font-weight: 400;">（不会公开）</span></label>
                        <input id="comment-email" type="email" name="author_email" value="{{ old('author_email') }}" required maxlength="191" autocomplete="email">
                    </div>
                </div>

                <div class="form-field">
                    <label for="comment-body">评论</label>
                    <textarea id="comment-body" name="body" required maxlength="2000" placeholder="只支持纯文本。">{{ old('body') }}</textarea>
                </div>

                <div class="form-field form-field--honeypot" aria-hidden="true">
                    <label for="comment-website">网站</label>
                    <input id="comment-website" type="text" name="website" tabindex="-1" autocomplete="off">
                </div>

                <button class="btn btn-primary" type="submit">提交评论 <x-icon name="arrow-right" :size="14" /></button>
            </form>
        </section>
    @endif
@endsection

@push('scripts')
    <script>
        (() => {
            const bar = document.getElementById('reading-progress');
            const body = document.getElementById('article-body');

            if (!bar || !body) return;

            const update = () => {
                const rect = body.getBoundingClientRect();
                const total = rect.height - window.innerHeight;
                const progress = total <= 0 ? 100 : Math.min(100, Math.max(0, (-rect.top / total) * 100));
                bar.style.width = progress + '%';
            };

            update();
            window.addEventListener('scroll', update, { passive: true });
            window.addEventListener('resize', update);
        })();
    </script>
@endpush