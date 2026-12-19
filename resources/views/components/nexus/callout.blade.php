@props([
    'tone' => 'info',
    'title' => null,
    'badge' => null,
    'icon' => null,
])

@php
    $tones = [
        'danger' => ['icon' => 'danger', 'role' => 'alert'],
        'warning' => ['icon' => 'alert', 'role' => 'status'],
        'success' => ['icon' => 'check', 'role' => 'status'],
        'info' => ['icon' => 'info', 'role' => 'status'],
    ];
    $tone = array_key_exists($tone, $tones) ? $tone : 'info';
    $meta = $tones[$tone];
@endphp

<div
    role="{{ $meta['role'] }}"
    {{ $attributes->merge(['class' => 'nexus-callout nexus-callout--'.$tone]) }}
>
    <span class="nexus-callout-icon nexus-swal-icon">
        <x-nexus.glyph :name="$icon ?? $meta['icon']" class="h-5 w-5" />
    </span>

    <div class="nexus-callout-body">
        @if ($title || $badge)
            <div class="nexus-callout-head">
                @if ($title)
                    <p class="nexus-callout-title">{{ $title }}</p>
                @endif
                @if ($badge)
                    <span class="nexus-callout-badge">{{ $badge }}</span>
                @endif
            </div>
        @endif

        @if ($slot->isNotEmpty())
            <div class="nexus-callout-text">{{ $slot }}</div>
        @endif

        @isset($chips)
            <div class="nexus-callout-chips">{{ $chips }}</div>
        @endisset
    </div>

    @isset($actions)
        <div class="nexus-callout-actions">{{ $actions }}</div>
    @endisset
</div>
