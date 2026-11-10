@php
    $modes = [
        'calendario' => 'Calendário',
        'agenda' => 'Agenda',
        'board' => 'Quadros',
        'gantt' => 'Conflitos',
        'cronograma' => 'Cronograma',
        'planejamento' => 'Planejamento',
    ];
    $active = $activeDisplayMode ?? null;
@endphp

<div>
    <span id="agenda-display-mode-label" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Modo de vista</span>
    <div class="mt-1 flex flex-wrap gap-2" role="group" aria-labelledby="agenda-display-mode-label">
        @foreach ($modes as $key => $label)
            <button
                type="button"
                wire:click="setDisplayMode('{{ $key }}')"
                aria-pressed="{{ $active === $key ? 'true' : 'false' }}"
                class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950 sm:flex-none {{ $active === $key ? 'bg-primary-600 text-white' : 'border border-slate-200 bg-white text-slate-800 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100' }}"
            >{{ $label }}</button>
        @endforeach
    </div>
</div>
