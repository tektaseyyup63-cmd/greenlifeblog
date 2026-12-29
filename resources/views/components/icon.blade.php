@props(['name', 'size' => 20, 'class' => ''])

<svg {{ $attributes->class(['greenlife-icon', $class])->merge(['width' => $size, 'height' => $size]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('compass')
            <circle cx="12" cy="12" r="9.25" />
            <path d="m15.7 8.3-2.2 5.2-5.2 2.2 2.2-5.2 5.2-2.2Z" />
            <path d="M12 2.75v1.5M21.25 12h-1.5M12 21.25v-1.5M2.75 12h1.5" />
            @break
        @case('search')
            <circle cx="10.8" cy="10.8" r="6.6" />
            <path d="m15.7 15.7 4.1 4.1" />
            @break
        @case('bookmark')
            <path d="M6.5 4.25h11v16l-5.5-3.6-5.5 3.6v-16Z" />
            @break
        @case('sun')
            <circle cx="12" cy="12" r="3.8" />
            <path d="M12 2.75v2M12 19.25v2M4.25 4.25l1.4 1.4m12.7 12.7 1.4 1.4M2.75 12h2m14.5 0h2M4.25 19.75l1.4-1.4m12.7-12.7 1.4-1.4" />
            @break
        @case('moon')
            <path d="M19.6 15.1A8.1 8.1 0 0 1 8.9 4.4 8.2 8.2 0 1 0 19.6 15.1Z" />
            @break
        @case('language')
            <path d="M3.5 6.5h10M8.5 4v2.5m3.4 0c-.8 4-3.2 6.6-7.1 8.5m1.3-6c1.2 2.3 3.1 4.2 5.8 5.5M14 19l3.5-8 3.5 8m-5.7-2.7h4.4" />
            @break
        @case('settings')
            <path d="M12 8.7a3.3 3.3 0 1 0 0 6.6 3.3 3.3 0 0 0 0-6.6Z" />
            <path d="m19.4 13.5 1.1.9-1.5 2.6-1.4-.5a7.7 7.7 0 0 1-1.7 1l-.3 1.5h-3l-.4-1.5a7.7 7.7 0 0 1-1.7-1l-1.4.5-1.5-2.6 1.1-.9a7.4 7.4 0 0 1 0-2l-1.1-.9 1.5-2.6 1.4.5a7.7 7.7 0 0 1 1.7-1l.4-1.5h3l.3 1.5a7.7 7.7 0 0 1 1.7 1l1.4-.5 1.5 2.6-1.1.9a7.4 7.4 0 0 1 0 2Z" transform="translate(-1.5 -1)" />
            @break
        @case('leaf')
            <path d="M19.8 4.2C11 4.1 5 6.3 5 12.3a5.2 5.2 0 0 0 5.2 5.2c6 0 8.2-6 8.1-13.3Z" />
            <path d="M4.5 20c2.7-4.5 6-7.3 10.4-9.5" />
            @break
        @case('nature')
            <path d="m12 3 6.2 7.2a7.8 7.8 0 1 1-12.4 0L12 3Z" />
            <path d="M8.2 14.2a4.1 4.1 0 0 0 4.1 4.1" />
            @break
        @case('science')
            <path d="M9 3.5h6m-4.5 0v6.1L5 19a1.2 1.2 0 0 0 1 1.8h12a1.2 1.2 0 0 0 1-1.8l-5.5-9.4V3.5" />
            <path d="M7.2 16h9.6m-7.1-3.2h4.6" />
            @break
        @case('history')
            <circle cx="12" cy="12" r="8.75" />
            <path d="M12 7v5l3.3 2M4.3 5.2 2.8 8l3 .4" />
            @break
        @case('space')
            <path d="M14.5 4.2c2.1-.9 4-.8 5.3-.5.3 1.3.4 3.2-.5 5.3-1.1 2.7-3.8 5.4-7.2 7.2l-4.8-4.8c1.8-3.4 4.5-6.1 7.2-7.2Z" />
            <circle cx="15.6" cy="8.4" r="1.4" />
            <path d="m7.3 11.2-2.5.4-1.5 2.8 4.1.3m5.2 2.3-.4 2.5-2.8 1.5-.3-4.1M5.7 17.2c-.6.6-.9 1.6-.8 2.5.9.1 1.9-.2 2.5-.8" />
            @break
        @case('ocean')
            <path d="M3 9c1.5 0 1.5-1 3-1s1.5 1 3 1 1.5-1 3-1 1.5 1 3 1 1.5-1 3-1 1.5 1 3 1M3 13c1.5 0 1.5-1 3-1s1.5 1 3 1 1.5-1 3-1 1.5 1 3 1 1.5-1 3-1 1.5 1 3 1M4 17c1.3 0 1.6-.8 2.8-1" />
            <path d="M16.5 16.8c1.4-1.8 3.2-1.6 4 0 .4 1-.1 2.2-1.4 2.2h-3.7" />
            @break
        @case('bell')
            <path d="M18 9a6 6 0 0 0-12 0c0 7-2.5 7-2.5 9h17C20.5 16 18 16 18 9ZM10 21h4" />
            @break
        @case('close')
            <path d="m6 6 12 12M18 6 6 18" />
            @break
        @case('menu')
            <path d="M4 7h16M4 12h16M4 17h16" />
            @break
    @endswitch
</svg>
