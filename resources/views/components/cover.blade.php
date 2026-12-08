@props(['article', 'version', 'category' => null, 'hero' => false])

@php
    $variant = $article->coverVariant();
    $image = $version?->featuredMedia?->url ?: $version?->cover_image;
    $label = $category?->name ?? 'Journal';
@endphp

<figure @if (! $image) aria-hidden="true" @endif @class(['cover', 'cover--'.$variant, 'cover--hero' => $hero])>
    @if ($image)
        <img src="{{ $image }}" alt="{{ $version?->title ?? '文章封面' }}" loading="{{ $hero ? 'eager' : 'lazy' }}">
    @else
        <div class="cover__grid" aria-hidden="true"></div>
        <span class="cover__index" aria-hidden="true">#{{ str_pad((string) $article->id, 2, '0', STR_PAD_LEFT) }}</span>
        <span class="cover__category">{{ $label }}</span>
        <span class="cover__word" aria-hidden="true">{{ mb_substr($label, 0, 1) }}</span>
    @endif
</figure>