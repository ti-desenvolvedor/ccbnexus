<x-app-layout>
    <x-slot name="header">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-primary-700 dark:text-primary-300">{{ __('Agenda') }}</div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Tipos de evento e siglas</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Cadastre a sigla, o nome por extenso, a ordem e os padrões de cada tipo. O texto do modelo entra na lista de batismos com data, hora e local do evento.</p>
        </div>
    </x-slot>

    <livewire:agenda.event-type-template-manager />
</x-app-layout>
