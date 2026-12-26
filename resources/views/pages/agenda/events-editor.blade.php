<x-app-layout>
    <x-slot name="header">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-primary-700 dark:text-primary-300">{{ __('Agenda') }}</div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ $event ? 'Editar evento' : 'Novo evento' }}</h1>
        </div>
    </x-slot>
    @if ($event)
        @can('respond', $event)
            <p class="mb-4 text-sm">
                <a href="{{ route('agenda.events.rsvp', $event) }}" wire:navigate class="font-semibold text-primary-600 hover:underline">Confirmar a minha participação / refeições</a>
            </p>
        @endcan
        @can('create', \App\Models\Event::class)
            <div class="mb-3"><x-nexus.screen-tour id="event-create" /></div>
        @endcan
        <livewire:agenda.event-form :event="$event" wire:key="ev-{{ $event->id }}" />
        <livewire:agenda.event-quick-drawer />
    @else
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-primary-200/70 bg-primary-50/60 px-4 py-2.5 text-sm dark:border-primary-800/60 dark:bg-primary-900/20">
            <p class="text-slate-700 dark:text-slate-200">{{ __('Primeira vez cadastrando? Veja o passo a passo com um evento de exemplo. Nada é salvo.') }}</p>
            <button type="button" x-data x-on:click="window.nexusStartTour?.('event-create')"
                class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-3 text-sm font-semibold text-primary-700 shadow-sm ring-1 ring-inset ring-primary-200 hover:bg-primary-50 dark:bg-slate-900 dark:text-primary-200 dark:ring-primary-800 dark:hover:bg-slate-800">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a.5.5 0 00.77.42l10-6.5a.5.5 0 000-.84l-10-6.5A.5.5 0 008 5.5z" /></svg>
                {{ __('Ver demonstração') }}
            </button>
        </div>
        <livewire:agenda.event-form wire:key="ev-new" />
    @endif
</x-app-layout>
