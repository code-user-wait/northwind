{!! '<'.'?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ config('app.name') }}</title>
        <link>{{ url('/') }}</link>
        <description>{{ config('app.name') }} · 写清楚，慢慢发</description>
        <language>zh-CN</language>
        <atom:link href="{{ route('feed') }}" rel="self" type="application/rss+xml" />
        @foreach ($articles as $article)
            @php($version = $article->publishedVersion)
            @if ($version)
                <item>
                    <title>{{ $version->title }}</title>
                    <link>{{ url('/'.$article->canonical_path) }}</link>
                    <guid isPermaLink="true">{{ url('/'.$article->canonical_path) }}</guid>
                    <pubDate>{{ $article->published_at?->timezone(config('blog.timezone'))->toRfc822String() }}</pubDate>
                    <description>{{ $version->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($version->body_html), 300) }}</description>
                </item>
            @endif
        @endforeach
    </channel>
</rss>