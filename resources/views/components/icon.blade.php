@props(['name', 'size' => 18, 'label' => null])

<svg
    width="{{ $size }}"
    height="{{ $size }}"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.7"
    stroke-linecap="round"
    stroke-linejoin="round"
    @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif
    {{ $attributes->merge(['class' => 'icon']) }}
>
    @switch($name)
        @case('search')
            <circle cx="11" cy="11" r="7"></circle>
            <path d="m20 20-3.5-3.5"></path>
            @break
        @case('arrow-right')
            <path d="M5 12h14"></path>
            <path d="m13 6 6 6-6 6"></path>
            @break
        @case('arrow-left')
            <path d="M19 12H5"></path>
            <path d="m11 18-6-6 6-6"></path>
            @break
        @case('arrow-up-right')
            <path d="M7 17 17 7"></path>
            <path d="M8 7h9v9"></path>
            @break
        @case('menu')
            <path d="M4 7h16M4 12h16M4 17h16"></path>
            @break
        @case('close')
            <path d="m6 6 12 12M18 6 6 18"></path>
            @break
        @case('book')
            <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5z"></path>
            <path d="M4 5.5v16"></path>
            @break
        @case('tag')
            <path d="M20 13 13 20l-9-9V4h7z"></path>
            <circle cx="8.5" cy="8.5" r="1"></circle>
            @break
        @case('folder')
            <path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            @break
        @case('pen')
            <path d="m4 20 4.5-1 10-10a2.1 2.1 0 0 0-3-3l-10 10z"></path>
            <path d="m14 6 4 4"></path>
            @break
        @case('chat')
            <path d="M21 12a8 8 0 0 1-8 8H5l-2 2v-7a8 8 0 1 1 18-3z"></path>
            @break
        @case('rss')
            <path d="M4 11a9 9 0 0 1 9 9"></path>
            <path d="M4 4a16 16 0 0 1 16 16"></path>
            <circle cx="5" cy="19" r="1"></circle>
            @break
        @case('check')
            <path d="m5 12 4 4L19 6"></path>
            @break
        @case('x')
            <path d="m6 6 12 12M18 6 6 18"></path>
            @break
        @case('trash')
            <path d="M4 7h16"></path>
            <path d="M9 7V4h6v3"></path>
            <path d="m6 7 1 13h10l1-13"></path>
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14"></path>
            @break
        @case('clock')
            <circle cx="12" cy="12" r="9"></circle>
            <path d="M12 7v5l3 2"></path>
            @break
        @case('user')
            <circle cx="12" cy="8" r="4"></circle>
            <path d="M4 21a8 8 0 0 1 16 0"></path>
            @break
        @case('home')
            <path d="m3 11 9-8 9 8"></path>
            <path d="M5 10v10h14V10"></path>
            @break
        @case('layers')
            <path d="m12 3 9 5-9 5-9-5z"></path>
            <path d="m3 13 9 5 9-5"></path>
            @break
        @case('settings')
            <circle cx="12" cy="12" r="3"></circle>
            <path d="M19 12a7 7 0 0 0-.1-1l2-1.5-2-3.5-2.3.9a7 7 0 0 0-1.7-1L14.5 3h-5l-.4 2.9a7 7 0 0 0-1.7 1L5 6l-2 3.5 2 1.5a7 7 0 0 0 0 2l-2 1.5 2 3.5 2.3-.9a7 7 0 0 0 1.7 1l.4 2.9h5l.4-2.9a7 7 0 0 0 1.7-1l2.3.9 2-3.5-2-1.5a7 7 0 0 0 .1-1z"></path>
            @break
        @case('external')
            <path d="M14 4h6v6"></path>
            <path d="M20 4 10 14"></path>
            <path d="M20 14v6H4V4h6"></path>
            @break
        @case('mail')
            <rect x="3" y="5" width="18" height="14" rx="2"></rect>
            <path d="m3 7 9 6 9-6"></path>
            @break
        @default
            <circle cx="12" cy="12" r="8"></circle>
    @endswitch
</svg>