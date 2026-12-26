@props([
    'action' => null,
    'label' => 'Segure para confirmar',
    'doneLabel' => 'Confirmado',
    'duration' => 1200,
])

@php($hintId = 'nx-hold-'.\Illuminate\Support\Str::random(6))

<button
    {{ $attributes->merge(['type' => 'button', 'class' => 'nx-hold inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-red-200 bg-white px-5 text-sm font-semibold text-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2 dark:border-red-900/60 dark:bg-slate-950 dark:text-red-300 dark:focus-visible:ring-offset-slate-950']) }}
    x-data="nxHoldConfirm({ action: @js($action), duration: @js((int) $duration) })"
    x-bind:class="{ 'is-holding': holding, 'is-done': done }"
    x-bind:style="'--nx-hold-ms:' + duration + 'ms'"
    x-on:pointerdown="start($event)"
    x-on:pointerup="cancel()"
    x-on:pointercancel="cancel()"
    x-on:lostpointercapture="cancel()"
    x-on:keydown.enter.prevent="start($event)"
    x-on:keydown.space.prevent="start($event)"
    x-on:keyup.enter="cancel()"
    x-on:keyup.space="cancel()"
    x-on:blur="cancel()"
    x-on:contextmenu.prevent
    aria-describedby="{{ $hintId }}"
>
    <span x-text="done ? @js($doneLabel) : @js($label)">{{ $label }}</span>
    <span class="nx-hold-fill" aria-hidden="true">
        <span x-text="done ? @js($doneLabel) : @js($label)">{{ $label }}</span>
    </span>
    <span id="{{ $hintId }}" class="sr-only">{{ __('Mantenha pressionado até a barra encher.') }}</span>
    <span class="sr-only" aria-live="polite" x-text="done ? @js($doneLabel) : ''"></span>
</button>
