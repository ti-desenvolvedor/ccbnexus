@props([
    'href',
    'prefix' => null,
    'exact' => false,
    'badge' => null,
    'navigate' => true,
])

@php
    $match = $exact
        ? "\$store.nexus.isActiveExact('".e($prefix ?? parse_url($href, PHP_URL_PATH) ?? '')."')"
        : "\$store.nexus.isActivePrefix('".e($prefix ?? parse_url($href, PHP_URL_PATH) ?? '')."')";
@endphp

<a
    href="{{ $href }}"
    @if ($navigate) wire:navigate @endif
    @click="$store.nexus.ensureSidebarExpandedForNavigation()"
    {{ $attributes->class(['sidebar-link']) }}
    :class="{{ $match }} ? 'is-active' : null"
    :aria-current="{{ $match }} ? 'page' : null"
>
    @if (isset($icon))
        <span class="sidebar-link-icon" aria-hidden="true">{{ $icon }}</span>
    @endif
    <span class="sidebar-link-label min-w-0 flex-1 truncate">{{ $slot }}</span>
    @if ($badge)
        <span class="sidebar-link-badge">{{ $badge > 99 ? '99+' : $badge }}</span>
    @endif
</a>
