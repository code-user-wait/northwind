{!! '<'.'?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ url('/') }}</loc>
        <changefreq>daily</changefreq>
    </url>
    @foreach ($articles as $article)
        <url>
            <loc>{{ url('/'.$article->canonical_path) }}</loc>
            @if ($article->published_at)
                <lastmod>{{ $article->published_at->toAtomString() }}</lastmod>
            @endif
            <changefreq>monthly</changefreq>
        </url>
    @endforeach
</urlset>