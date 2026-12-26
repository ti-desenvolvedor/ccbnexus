@props([
    'label',
    'description' => null,
    'checked' => false,
])

@php($labelId = 'nx-switch-'.\Illuminate\Support\Str::random(6))

<div
    {{ $attributes->whereDoesntStartWith('wire:model')->merge(['class' => 'flex items-center justify-between gap-4']) }}
    x-data="{ on: @js((bool) $checked) }"
    x-modelable="on"
    {{ $attributes->wire('model') }}
>
    <div class="min-w-0">
        <div id="{{ $labelId }}" class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $label }}</div>
        @if ($description)
            <div class="text-xs text-slate-500 dark:text-slate-400">{{ $description }}</div>
        @endif
    </div>
    <button
        type="button"
        role="switch"
        class="nx-switch group grid min-h-11 shrink-0 place-items-center focus:outline-none"
        aria-labelledby="{{ $labelId }}"
        aria-checked="{{ $checked ? 'true' : 'false' }}"
        x-bind:aria-checked="on ? 'true' : 'false'"
        x-on:click="on = !on"
    >
        <span
            class="nx-switch-track flex h-8 w-[3.25rem] items-center rounded-full p-[3px] group-focus-visible:ring-2 group-focus-visible:ring-primary-500 group-focus-visible:ring-offset-2 dark:group-focus-visible:ring-offset-slate-950"
            x-bind:class="on ? 'bg-primary-600' : 'bg-slate-300 dark:bg-slate-700'"
        >
            <span class="nx-switch-thumb h-[1.625rem] w-[1.625rem] rounded-full bg-white shadow-[0_1px_3px_rgb(15_23_42/0.3)]"></span>
        </span>
    </button>
</div>
