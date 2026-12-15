@props([
    'id',
    'title',
    'description' => null,
    'close',
    'width' => 'sm:max-w-lg',
])

@php
    $closeJs = '$wire.'.(str_contains($close, '(') ? $close : $close.'()');
@endphp

<div
    class="fixed inset-0 z-[100] flex items-end justify-center sm:items-center sm:p-6"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
    x-data
    x-init="$nextTick(() => ($el.querySelector('[autofocus]') || $el.querySelector('input, textarea, button'))?.focus())"
    x-on:keydown.escape.window.prevent="{{ $closeJs }}"
>
    <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-[2px]" wire:click="{{ $close }}"></div>
    <div {{ $attributes->merge(['class' => 'import-modal-panel relative flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-2xl bg-white text-slate-900 shadow-2xl shadow-slate-950/20 sm:rounded-2xl dark:bg-slate-900 dark:text-slate-100 '.$width]) }}>
        <header class="flex items-start justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800">
            <div class="min-w-0">
                <h2 id="{{ $id }}-title" class="text-base font-semibold">{{ $title }}</h2>
                @if ($description)
                    <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">{{ $description }}</p>
                @endif
            </div>
            <button type="button" wire:click="{{ $close }}" data-modal-close aria-label="Fechar" class="-mr-2 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-300 dark:hover:bg-slate-800">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6L6 18" /></svg>
            </button>
        </header>
        <div class="min-h-0 flex-1 overflow-y-auto px-5 py-4">
            {{ $slot }}
        </div>
        @isset($footer)
            <footer class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3 sm:flex-row sm:justify-end dark:border-slate-800 dark:bg-slate-950">
                {{ $footer }}
            </footer>
        @endisset
    </div>
</div>
