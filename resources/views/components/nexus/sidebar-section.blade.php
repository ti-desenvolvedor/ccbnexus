@props([
    'key',
    'label',
    'activePrefixes' => [],
    'badge' => null,
])

@php
    $prefixesJson = \Illuminate\Support\Js::from($activePrefixes);
@endphp

<div class="sidebar-section" data-sidebar-section="{{ $key }}">
    <button
        type="button"
        class="sidebar-root"
        title="{{ $label }}"
        @click="$store.nexus.toggleMenu(@js($key))"
        :class="$store.nexus.isActivePrefix({{ $prefixesJson }}) ? 'is-active' : null"
        :aria-expanded="!!$store.nexus.menu[{{ \Illuminate\Support\Js::from($key) }}] || $store.nexus.isActivePrefix({{ $prefixesJson }})"
        aria-controls="sidebar-branch-{{ $key }}"
    >
        <span class="sidebar-root-icon" aria-hidden="true">@isset($icon){{ $icon }}@endisset</span>
        <span class="sidebar-copy min-w-0 flex-1 truncate">{{ $label }}</span>
        @if ($badge)
            <span class="sidebar-badge">{{ $badge > 99 ? '99+' : $badge }}</span>
        @endif
        <svg class="sidebar-chevron h-4 w-4 shrink-0 transition" :class="{ 'rotate-90': !!$store.nexus.menu[{{ \Illuminate\Support\Js::from($key) }}] || $store.nexus.isActivePrefix({{ $prefixesJson }}) }" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
            <path stroke-width="2" stroke-linecap="round" d="M9 6l6 6-6 6" />
        </svg>
    </button>

    <div
        id="sidebar-branch-{{ $key }}"
        x-show="!!$store.nexus.menu[{{ \Illuminate\Support\Js::from($key) }}] || $store.nexus.isActivePrefix({{ $prefixesJson }})"
        x-cloak
        x-transition
        class="sidebar-branch"
    >
        {{ $slot }}
    </div>
</div>
