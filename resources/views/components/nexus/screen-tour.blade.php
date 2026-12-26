@props(['id'])

<button
    type="button"
    x-data
    x-on:click="window.nexusStartTour?.(@js($id))"
    {{ $attributes->class('-ml-2 inline-flex min-h-11 items-center gap-1.5 rounded-xl px-2 text-sm font-semibold text-primary-700 hover:bg-primary-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-primary-300 dark:hover:bg-primary-900/20') }}
>
    <x-nexus.glyph name="info" class="h-4 w-4" />
    {{ __('Como usar esta tela') }}
</button>
