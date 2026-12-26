@props([
    'action' => null,
    'label' => 'Arraste para confirmar',
    'doneLabel' => 'Confirmado',
])

@php($hintId = 'nx-slide-'.\Illuminate\Support\Str::random(6))

<div
    {{ $attributes->merge(['class' => 'nx-slide w-full max-w-sm bg-slate-100 ring-1 ring-inset ring-slate-200 dark:bg-slate-900 dark:ring-slate-800']) }}
    x-data="nxSlideConfirm({ action: @js($action) })"
    x-ref="track"
    x-bind:class="{ 'is-dragging': dragging, 'is-done': done }"
>
    <span
        class="nx-slide-fill"
        aria-hidden="true"
        x-bind:style="'clip-path: inset(0 calc(100% - ' + (x + ($refs.knob?.offsetWidth ?? 44) + 8) + 'px) 0 0 round 9999px)'"
        style="clip-path: inset(0 100% 0 0)"
    ></span>

    <span
        class="pointer-events-none absolute inset-0 flex items-center justify-center pl-12 text-sm font-semibold text-slate-600 dark:text-slate-300"
        aria-hidden="true"
        x-bind:style="'opacity:' + Math.max(0, 1 - progress * 1.6)"
    >{{ $label }}</span>

    <span
        class="pointer-events-none absolute inset-0 flex items-center justify-center pr-12 text-sm font-semibold text-white"
        aria-hidden="true"
        x-bind:style="'opacity:' + (done ? 1 : 0)"
        style="opacity:0"
    >{{ $doneLabel }}</span>

    <button
        type="button"
        x-ref="knob"
        class="nx-slide-knob grid h-11 w-11 place-items-center rounded-full bg-white text-primary-700 shadow-[0_2px_6px_rgb(15_23_42/0.18)] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:bg-slate-100"
        x-bind:style="'transform: translateX(' + x + 'px)'"
        x-on:pointerdown="down($event)"
        x-on:pointermove="move($event)"
        x-on:pointerup="up()"
        x-on:pointercancel="up()"
        x-on:keydown="key($event)"
        aria-label="{{ $label }}"
        aria-describedby="{{ $hintId }}"
    >
        <svg x-show="!done" class="nx-slide-hint h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 7l5 5-5 5M13 7l5 5-5 5" />
        </svg>
        <svg x-show="done" style="display:none" class="h-5 w-5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M5.5 12.5l4 4 9-9.5" />
        </svg>
    </button>
    <span id="{{ $hintId }}" class="sr-only">{{ __('Arraste até o fim ou pressione Enter para confirmar.') }}</span>
    <span class="sr-only" aria-live="polite" x-text="done ? @js($doneLabel) : ''"></span>
</div>
