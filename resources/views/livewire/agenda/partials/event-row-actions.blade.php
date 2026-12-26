@php
    $actionClass = 'inline-flex min-h-[44px] min-w-[44px] items-center justify-center gap-1.5 rounded-lg px-2 font-semibold text-primary-700 hover:bg-primary-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-primary-300 dark:hover:bg-primary-950/40';
    $labelClass = 'sr-only xl:not-sr-only';
@endphp
@can('respond', $e)
    <a href="{{ route('agenda.events.rsvp', $e) }}" wire:navigate class="{{ $actionClass }}" title="Confirmar presença"><x-nexus.glyph name="check" class="h-4 w-4" /><span class="{{ $labelClass }}">Confirmar</span></a>
@endcan
@can('update', $e)
    @if ($e->isSeriesOccurrence())
        <button type="button" wire:click="openQuickEdit({{ (int) $e->id }})" class="{{ $actionClass }}" title="Alterar só esta data"><x-nexus.glyph name="calendar" class="h-4 w-4" /><span class="{{ $labelClass }}">Esta data</span></button>
        <a href="{{ route('agenda.events.edit', $e->agendaEditId()) }}" wire:navigate class="{{ $actionClass }}" title="Editar toda a série"><x-nexus.glyph name="refresh" class="h-4 w-4" /><span class="{{ $labelClass }}">Série</span></a>
    @else
        <a href="{{ route('agenda.events.edit', $e->agendaEditId()) }}" wire:navigate class="{{ $actionClass }}" title="Editar"><x-nexus.glyph name="pencil" class="h-4 w-4" /><span class="{{ $labelClass }}">Editar</span></a>
    @endif
@endcan
@can('create', \App\Models\Event::class)
    <a href="{{ route('agenda.events.create', ['duplicar' => $e->id]) }}" wire:navigate class="{{ $actionClass }}" title="Duplicar"><x-nexus.glyph name="copy" class="h-4 w-4" /><span class="{{ $labelClass }}">Duplicar</span></a>
@endcan
