@php $actionClass = 'inline-flex min-h-[44px] items-center gap-1.5 rounded-lg px-2 font-semibold text-primary-700 hover:bg-primary-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-primary-300 dark:hover:bg-primary-950/40'; @endphp
@can('respond', $e)
    <a href="{{ route('agenda.events.rsvp', $e) }}" wire:navigate class="{{ $actionClass }}"><x-nexus.glyph name="check" class="h-4 w-4" />Confirmar</a>
@endcan
@can('update', $e)
    @if ($e->isSeriesOccurrence())
        <button type="button" wire:click="openQuickEdit({{ (int) $e->id }})" class="{{ $actionClass }}"><x-nexus.glyph name="calendar" class="h-4 w-4" />Esta data</button>
        <a href="{{ route('agenda.events.edit', $e->agendaEditId()) }}" wire:navigate class="{{ $actionClass }}"><x-nexus.glyph name="refresh" class="h-4 w-4" />Série</a>
    @else
        <a href="{{ route('agenda.events.edit', $e->agendaEditId()) }}" wire:navigate class="{{ $actionClass }}"><x-nexus.glyph name="pencil" class="h-4 w-4" />Editar</a>
    @endif
@endcan
