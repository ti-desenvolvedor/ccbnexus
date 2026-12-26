@props([
    'action' => null,
    'label' => 'Salvar',
    'busyLabel' => 'Salvando…',
    'doneLabel' => 'Salvo',
    'errorLabel' => 'Não salvou',
])

<button
    {{ $attributes->merge(['type' => 'button', 'class' => 'nx-submit inline-flex min-h-11 items-center justify-center rounded-xl bg-primary-600 px-5 text-sm font-semibold text-white hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950']) }}
    x-data="nxSubmitCheck({ action: @js($action) })"
    x-on:click="run()"
    x-bind:data-state="state"
    x-bind:aria-busy="state === 'busy'"
    data-state="idle"
>
    <span class="nx-stack">
        <span class="nx-swap" x-bind:class="{ 'is-off': state !== 'idle' }">{{ $label }}</span>
        <span class="nx-swap is-off" x-bind:class="{ 'is-off': state !== 'busy' && state !== 'done' }" aria-hidden="true">
            <svg class="nx-check" viewBox="0 0 24 24">
                <circle class="nx-check-ring" cx="12" cy="12" r="9" />
                <path class="nx-check-mark" d="M7.75 12.25l2.75 2.75 5.75-6" />
            </svg>
            <span class="nx-stack">
                <span class="nx-swap is-off" x-bind:class="{ 'is-off': state !== 'busy' }">{{ $busyLabel }}</span>
                <span class="nx-swap is-off" x-bind:class="{ 'is-off': state !== 'done' }">{{ $doneLabel }}</span>
            </span>
        </span>
        <span class="nx-swap is-off" x-bind:class="{ 'is-off': state !== 'error' }" aria-hidden="true">{{ $errorLabel }}</span>
    </span>
    <span class="sr-only" aria-live="polite" x-text="({ busy: @js($busyLabel), done: @js($doneLabel), error: @js($errorLabel) })[state] ?? ''"></span>
</button>
