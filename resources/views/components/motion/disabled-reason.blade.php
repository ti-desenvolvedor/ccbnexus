@props([
    'disabled' => false,
    'reason' => '',
])

@php
    $base = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950';
@endphp

@if (! $disabled)
    <button {{ $attributes->merge(['type' => 'button', 'class' => $base.' bg-primary-600 text-white hover:bg-primary-700 focus-visible:ring-primary-500']) }}>
        {{ $slot }}
    </button>
@else
    @php($reasonId = 'nx-why-'.\Illuminate\Support\Str::random(6))
    <span
        class="nx-why relative inline-flex"
        x-data="nxDisabledReason()"
        x-bind:class="{ 'is-open': open }"
        x-on:mouseenter="open = true"
        x-on:mouseleave="hide()"
        x-on:keydown.escape="hide()"
    >
        <button
            x-ref="button"
            {{ $attributes->whereDoesntStartWith(['wire:', 'x-on:', '@', 'href', 'type'])->merge(['class' => $base.' cursor-not-allowed bg-slate-200 text-slate-500 focus-visible:ring-slate-400 dark:bg-slate-800 dark:text-slate-400']) }}
            type="button"
            aria-disabled="true"
            aria-describedby="{{ $reasonId }}"
            x-on:click.prevent="explain()"
            x-on:focus="open = true"
            x-on:blur="hide()"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <rect x="5" y="10.5" width="14" height="9.5" rx="2" />
                <path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5" />
            </svg>
            {{ $slot }}
        </button>
        <span
            id="{{ $reasonId }}"
            role="tooltip"
            class="nx-why-tip w-max max-w-[16rem] rounded-lg border-slate-900 bg-slate-900 px-3 py-2 text-xs font-medium leading-snug text-white shadow-lg dark:border-slate-100 dark:bg-slate-100 dark:text-slate-900"
        >{{ $reason }}</span>
    </span>
@endif
