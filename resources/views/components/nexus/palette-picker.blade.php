@props([
    'size' => 'md', // sm | md
])

@php
    $options = \App\Support\NexusUi::paletteSelectOptions();
    $btn = $size === 'sm'
        ? 'flex w-full items-center justify-center gap-1.5 rounded-lg px-2 py-2 text-center text-xs font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 focus-visible:ring-offset-[rgb(var(--topbar-bg)_/_1)] dark:focus-visible:ring-offset-slate-900'
        : 'flex min-h-11 w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-left text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 focus-visible:ring-offset-[rgb(var(--topbar-bg)_/_1)] dark:focus-visible:ring-offset-slate-900';
    $dot = $size === 'sm' ? 'h-4 w-4' : 'h-5 w-5';
@endphp

<div {{ $attributes->class(['grid grid-cols-2 gap-1.5']) }}>
    @foreach ($options as $opt)
        <button
            type="button"
            role="menuitem"
            class="{{ $btn }}"
            :class="$store.nexus.palette === @js($opt['value']) ? 'bg-primary-600 text-white shadow-sm' : 'text-[rgb(var(--topbar-text)_/_1)] hover:bg-[rgb(var(--topbar-muted)_/_0.14)]'"
            @click="$store.nexus.setPalette(@js($opt['value'])); open = false"
        >
            <span class="{{ $dot }} shrink-0 rounded-full" style="background-color:{{ $opt['swatch'] }};box-shadow:inset 0 0 0 1px rgb(0 0 0 / .35)" aria-hidden="true"></span>
            {{ $opt['label'] }}
        </button>
    @endforeach
</div>
