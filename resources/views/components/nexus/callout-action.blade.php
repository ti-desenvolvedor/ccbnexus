@props([
    'href' => null,
    'variant' => 'solid',
    'arrow' => false,
])

@php
    $class = 'nexus-callout-btn'.($variant === 'ghost' ? ' nexus-callout-btn--ghost' : '');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>
        <span>{{ $slot }}</span>
        @if ($arrow)
            <x-nexus.glyph name="arrow-right" class="h-4 w-4" />
        @endif
    </a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $class]) }}>
        <span>{{ $slot }}</span>
        @if ($arrow)
            <x-nexus.glyph name="arrow-right" class="h-4 w-4" />
        @endif
    </button>
@endif
