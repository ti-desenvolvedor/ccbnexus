@props([
    'href',
])

<a
    href="{{ $href }}"
    {{ $attributes->merge(['class' => 'nx-grow inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary-600 px-5 text-sm font-semibold text-white hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950']) }}
    x-data="nxGrowNext({ href: @js($href) })"
    x-on:click="go($event)"
>
    {{ $slot }}
    <svg class="nx-grow-arrow h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M5 12h14M13 6l6 6-6 6" />
    </svg>
</a>
