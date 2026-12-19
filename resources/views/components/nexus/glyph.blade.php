@props(['name' => 'info'])

<svg {{ $attributes->merge(['class' => 'shrink-0']) }} width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
    @switch($name)
        @case('check')
            <circle cx="12" cy="12" r="8" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.2 2.2 4.8-5" />
            @break
        @case('alert')
            <path stroke-width="2" stroke-linejoin="round" d="M12 3.5 20.5 18.5h-17z" />
            <path stroke-width="2" stroke-linecap="round" d="M12 9v4" />
            <circle cx="12" cy="16.2" r="0.8" fill="currentColor" stroke="none" />
            @break
        @case('danger')
            <circle cx="12" cy="12" r="8" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" d="M12 8v5" />
            <circle cx="12" cy="16.2" r="0.8" fill="currentColor" stroke="none" />
            @break
        @case('mail')
            <rect x="3.5" y="5.5" width="17" height="13" rx="2" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M4 7l8 6 8-6" />
            @break
        @case('trash')
            <path stroke-width="2" stroke-linecap="round" d="M5 7h14" />
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M9 7V5h6v2M7 7l1 13h8l1-13" />
            @break
        @case('ban')
            <circle cx="12" cy="12" r="8" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" d="M7.2 7.2 16.8 16.8" />
            @break
        @case('reject')
            <circle cx="12" cy="12" r="8" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" d="M9 9l6 6M15 9l-6 6" />
            @break
        @case('refresh')
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M20 12a8 8 0 0 0-13.7-5.6L4 8" />
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M4 4v4h4" />
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M4 12a8 8 0 0 0 13.7 5.6L20 16" />
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M20 20v-4h-4" />
            @break
        @case('help')
            <circle cx="12" cy="12" r="8" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M9.5 9.5a2.5 2.5 0 1 1 4 2c-.8.6-1.5 1.1-1.5 2.2" />
            <circle cx="12" cy="16.6" r="0.8" fill="currentColor" stroke="none" />
            @break
        @case('photo')
            <rect x="4" y="5" width="16" height="14" rx="2" stroke-width="2" />
            <circle cx="9" cy="10" r="1.3" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M4 16.5 8.2 12l3 3 2.2-2.2L20 16.5" />
            <path stroke-width="2" stroke-linecap="round" d="M5 19 19 5" />
            @break
        @case('calendar')
            <rect x="4" y="5" width="16" height="15" rx="2" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" d="M8 3.5v4M16 3.5v4M4 10h16" />
            @break
        @case('undo')
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 1 0 9-9" />
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3 4v5h5" />
            @break
        @case('person')
            <circle cx="12" cy="8" r="3" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" d="M6 19.2c.9-3 3-4.5 6-4.5s5.1 1.5 6 4.5" />
            @break
        @case('eye')
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6.5 6.5 12 6.5 21.5 12 21.5 12 17.5 17.5 12 17.5 2.5 12 2.5 12Z" />
            <circle cx="12" cy="12" r="2.25" stroke-width="2" />
            @break
        @case('arrow-right')
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" />
            @break
        @case('document')
            <path stroke-width="2" stroke-linejoin="round" d="M7 3.5h7l4 4v13H7z" />
            <path stroke-width="2" stroke-linejoin="round" d="M14 3.5v4h4" />
            <path stroke-width="2" stroke-linecap="round" d="M10 13h5M10 16.5h3" />
            @break
        @case('eye-off')
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M9.9 6.7A9.6 9.6 0 0 1 12 6.5c5.5 0 9.5 5.5 9.5 5.5a17 17 0 0 1-2.4 2.8M6.6 8.1C4.1 9.7 2.5 12 2.5 12s4 5.5 9.5 5.5c1.4 0 2.7-.3 3.8-.9" />
            <path stroke-width="2" stroke-linecap="round" d="M4 4l16 16" />
            @break
        @case('sparkle')
            <path stroke-width="2" stroke-linejoin="round" d="M12 4l1.8 4.7L18.5 10.5l-4.7 1.8L12 17l-1.8-4.7L5.5 10.5l4.7-1.8z" />
            <path stroke-width="2" stroke-linecap="round" d="M18.5 17v3M17 18.5h3" />
            @break
        @case('columns')
            <rect x="4" y="4.5" width="16" height="15" rx="2" stroke-width="2" />
            <path stroke-width="2" d="M12 4.5v15" />
            @break
        @case('page-break')
            <path stroke-width="2" stroke-linejoin="round" d="M6 3.5h12v6H6zM6 14.5h12v6H6z" />
            <path stroke-width="2" stroke-linecap="round" stroke-dasharray="1.5 2.5" d="M3 12h18" />
            @break
        @case('rows')
            <rect x="4" y="4.5" width="16" height="15" rx="2" stroke-width="2" />
            <path stroke-width="2" d="M4 9.5h16M4 14.5h16" />
            @break
        @case('layers')
            <path stroke-width="2" stroke-linejoin="round" d="M12 4 20.5 8.5 12 13 3.5 8.5z" />
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3.5 12.5 12 17l8.5-4.5M3.5 16.5 12 21l8.5-4.5" />
            @break
        @case('text')
            <path stroke-width="2" stroke-linecap="round" d="M5 6.5h14M5 10.5h14M5 14.5h14M5 18.5h9" />
            @break
        @case('table')
            <rect x="3.5" y="5" width="17" height="14" rx="2" stroke-width="2" />
            <path stroke-width="2" d="M3.5 10h17M3.5 14.5h17M9.5 10v9" />
            @break
        @case('table-text')
            <path stroke-width="2" stroke-linecap="round" d="M4 4h16M4 7.5h10" />
            <rect x="3.5" y="10.5" width="17" height="10" rx="2" stroke-width="2" />
            <path stroke-width="2" d="M3.5 15.5h17M9.5 10.5v10" />
            @break
        @case('list')
            <path stroke-width="2" stroke-linecap="round" d="M9 6.5h11M9 12h11M9 17.5h11" />
            <circle cx="4.75" cy="6.5" r="1" fill="currentColor" stroke="none" />
            <circle cx="4.75" cy="12" r="1" fill="currentColor" stroke="none" />
            <circle cx="4.75" cy="17.5" r="1" fill="currentColor" stroke="none" />
            @break
        @case('history')
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3.5 12a8.5 8.5 0 1 0 2.5-6" />
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3.5 4v4h4M12 8v4.5l3 2" />
            @break
        @case('download')
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M12 4v11M7.5 10.5 12 15l4.5-4.5M5 19.5h14" />
            @break
        @case('file-plus')
            <path stroke-width="2" stroke-linejoin="round" d="M7 3.5h7l4 4v13H7z" />
            <path stroke-width="2" stroke-linejoin="round" d="M14 3.5v4h4" />
            <path stroke-width="2" stroke-linecap="round" d="M12.5 11v6M9.5 14h6" />
            @break
        @case('file-word')
            <path stroke-width="2" stroke-linejoin="round" d="M7 3.5h7l4 4v13H7z" />
            <path stroke-width="2" stroke-linejoin="round" d="M14 3.5v4h4" />
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M9.5 12l1 5 2-3.5 2 3.5 1-5" />
            @break
        @case('spinner')
            <circle cx="12" cy="12" r="8" stroke-width="2" opacity="0.25" />
            <path stroke-width="2" stroke-linecap="round" d="M20 12a8 8 0 0 0-8-8" />
            @break
        @case('layout')
            <rect x="4" y="4" width="16" height="16" rx="2" stroke-width="2" />
            <path stroke-width="2" d="M4 9.5h16M10 9.5V20" />
            @break
        @case('plus')
            <path stroke-width="2" stroke-linecap="round" d="M12 5v14M5 12h14" />
            @break
        @case('search')
            <circle cx="11" cy="11" r="6.5" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" d="m16 16 4 4" />
            @break
        @case('chevron-left')
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M14.5 6 8.5 12l6 6" />
            @break
        @case('chevron-right')
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="m9.5 6 6 6-6 6" />
            @break
        @case('chevron-up')
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="m6 14.5 6-6 6 6" />
            @break
        @case('chevron-down')
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="m6 9.5 6 6 6-6" />
            @break
        @case('grip')
            <path stroke-width="2.5" stroke-linecap="round" d="M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01" />
            @break
        @case('clock')
            <circle cx="12" cy="12" r="8" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M12 8v4.5l3 1.8" />
            @break
        @case('map-pin')
            <path stroke-width="2" stroke-linejoin="round" d="M12 20.5s-6.5-5.6-6.5-10.5a6.5 6.5 0 0 1 13 0c0 4.9-6.5 10.5-6.5 10.5Z" />
            <circle cx="12" cy="10" r="2.3" stroke-width="2" />
            @break
        @case('tag')
            <path stroke-width="2" stroke-linejoin="round" d="M3.5 12.2V4.5a1 1 0 0 1 1-1h7.7l8.3 8.3a1 1 0 0 1 0 1.4l-7.1 7.1a1 1 0 0 1-1.4 0z" />
            <circle cx="8" cy="8" r="1.3" fill="currentColor" stroke="none" />
            @break
        @case('filter')
            <path stroke-width="2" stroke-linecap="round" d="M4 6.5h16M7 12h10M10 17.5h4" />
            @break
        @case('pencil')
            <path stroke-width="2" stroke-linejoin="round" d="M4.5 19.5 5.3 15.6 15.6 5.3a1.8 1.8 0 0 1 2.6 0l.5.5a1.8 1.8 0 0 1 0 2.6L8.4 18.7z" />
            <path stroke-width="2" stroke-linecap="round" d="M13.5 7.5l3 3" />
            @break
        @case('chat')
            <path stroke-width="2" stroke-linejoin="round" d="M4.5 19.5 5.6 16A7.5 7.5 0 1 1 8.3 18.6z" />
            @break
        @case('grid')
            <rect x="4" y="4.5" width="16" height="15" rx="2" stroke-width="2" />
            <path stroke-width="2" d="M4 9.5h16M4 14.5h16M9.3 9.5v10M14.7 9.5v10" />
            @break
        @case('calendar-week')
            <rect x="4" y="5" width="16" height="15" rx="2" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" d="M8 3.5v4M16 3.5v4M4 10h16M8 14.5h8" />
            @break
        @case('share')
            <circle cx="18" cy="5.5" r="2.5" stroke-width="2" />
            <circle cx="6" cy="12" r="2.5" stroke-width="2" />
            <circle cx="18" cy="18.5" r="2.5" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" d="M8.2 10.8l7.6-4.1M8.2 13.2l7.6 4.1" />
            @break
        @case('copy')
            <rect x="9" y="9" width="11" height="11" rx="2" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" d="M5 15V6a2 2 0 0 1 2-2h8" />
            @break
        @case('external')
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M14 4h6v6M20 4l-9 9" />
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M18 14v4.5a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 4 18.5v-11A1.5 1.5 0 0 1 5.5 6H10" />
            @break
        @case('lock')
            <rect x="5" y="10.5" width="14" height="9.5" rx="2" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5" />
            @break
        @case('seal')
            <circle cx="12" cy="12" r="8" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.2 2.2 4.8-5" />
            @break
        @default
            <circle cx="12" cy="12" r="8" stroke-width="2" />
            <path stroke-width="2" stroke-linecap="round" d="M12 11v5" />
            <circle cx="12" cy="8" r="0.8" fill="currentColor" stroke="none" />
    @endswitch
</svg>
