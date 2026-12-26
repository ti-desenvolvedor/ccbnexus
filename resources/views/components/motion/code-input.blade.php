@props([
    'action' => null,
    'length' => 4,
    'label' => 'Código',
    'wrongMessage' => 'Código incorreto. Confira e digite de novo.',
    'rightMessage' => 'Código confirmado.',
])

@php
    $length = max(1, min(8, (int) $length));
    $labelId = 'nx-code-'.\Illuminate\Support\Str::random(6);
@endphp

<div
    {{ $attributes->merge(['class' => 'space-y-2']) }}
    x-data="nxCodeInput({ action: @js($action), length: @js($length), wrongMessage: @js($wrongMessage), rightMessage: @js($rightMessage) })"
>
    <div class="text-sm font-semibold text-slate-700 dark:text-slate-200" id="{{ $labelId }}">{{ $label }}</div>
    <div class="flex gap-2" x-ref="boxes" role="group" aria-labelledby="{{ $labelId }}">
        @for ($i = 0; $i < $length; $i++)
            <input
                type="text"
                inputmode="numeric"
                maxlength="{{ $length }}"
                @if ($i === 0) autocomplete="one-time-code" @else autocomplete="off" @endif
                aria-label="{{ __('Dígito :n de :total', ['n' => $i + 1, 'total' => $length]) }}"
                x-bind:value="digits[{{ $i }}]"
                x-on:input="onInput({{ $i }}, $event)"
                x-on:keydown="onKeydown({{ $i }}, $event)"
                x-on:paste="onPaste($event)"
                x-on:focus="$event.target.select()"
                x-bind:disabled="state === 'checking'"
                x-bind:aria-invalid="state === 'wrong'"
                class="h-14 w-12 rounded-xl border-slate-300 bg-white text-center text-xl font-semibold tabular-nums text-slate-900 transition-colors focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                x-bind:class="{
                    '!border-red-500 !bg-red-50 !text-red-700 dark:!bg-red-950/40 dark:!text-red-300': state === 'wrong',
                    '!border-emerald-500 !bg-emerald-50 !text-emerald-800 dark:!bg-emerald-950/40 dark:!text-emerald-300': state === 'right',
                }"
            />
        @endfor
    </div>
    <p
        class="min-h-5 text-sm"
        aria-live="polite"
        x-bind:class="state === 'wrong' ? 'text-red-700 dark:text-red-300' : 'text-emerald-700 dark:text-emerald-300'"
        x-text="message"
    ></p>
</div>
