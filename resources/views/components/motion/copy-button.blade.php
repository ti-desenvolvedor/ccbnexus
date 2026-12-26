@props([
    'text' => null,
    'from' => null,
    'label' => 'Copiar',
    'doneLabel' => 'Copiado',
    'duration' => 1000,
])

<button
    {{ $attributes->merge(['type' => 'button', 'class' => 'nx-copy inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:hover:bg-slate-900 dark:focus-visible:ring-offset-slate-950']) }}
    x-data="nxCopy({ text: @js($text), from: @js($from), duration: @js((int) $duration) })"
    x-on:click="copy()"
    x-bind:data-copied="copied"
>
    <span class="nx-stack">
        <span class="nx-swap" x-bind:class="{ 'is-off': copied }">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                <rect x="8.5" y="8.5" width="11" height="11" rx="2" />
                <path d="M15.5 8.5V6.5a2 2 0 0 0-2-2h-7a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h2" />
            </svg>
            {{ $label }}
        </span>
        <span class="nx-swap is-off text-emerald-700 dark:text-emerald-300" x-bind:class="{ 'is-off': !copied }" aria-hidden="true">
            <svg class="nx-copy-check h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5.5 12.5l4 4 9-9.5" />
            </svg>
            {{ $doneLabel }}
        </span>
    </span>
    <span class="sr-only" aria-live="polite" x-text="copied ? @js($doneLabel) : ''"></span>
</button>
