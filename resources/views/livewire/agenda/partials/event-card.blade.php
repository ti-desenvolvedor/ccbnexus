@php
    $past = ($listMode ?? '') === 'series' ? $e->seriesHasEnded() : $e->hasEnded();
    $startsAt = $e->starts_at->timezone(config('app.timezone'));
    $place = $e->meetingRoom?->name ?? $e->location?->name;
    $attendant = $e->attendantLabel();
    $meta = $past ? 'text-slate-400 dark:text-slate-500' : 'text-slate-600 dark:text-slate-300';
@endphp
<article @class([
    'rounded-xl border p-3 text-sm shadow-sm',
    'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950' => ! $past,
    'border-slate-100 bg-slate-50 text-slate-500 shadow-none dark:border-slate-900 dark:bg-slate-900/40 dark:text-slate-400' => $past,
])>
    <div class="flex items-start justify-between gap-3">
        <div @class(['min-w-0 text-base', 'font-semibold text-slate-900 dark:text-slate-100' => ! $past, 'font-medium' => $past])>{{ $e->displayTitle() }}</div>
        <x-ui.badge :tone="$e->effectiveStatusTone()" class="shrink-0">{{ $e->effectiveStatusLabel() }}</x-ui.badge>
    </div>
    <ul class="mt-2 space-y-1 {{ $meta }}">
        <li class="flex items-center gap-2 tabular-nums">
            <x-nexus.glyph name="clock" class="h-4 w-4 text-slate-400 dark:text-slate-500" />
            {{ $startsAt->format('d/m/Y') }} · {{ $startsAt->format('H:i') }}
        </li>
        <li class="flex items-center gap-2">
            <x-nexus.glyph name="tag" class="h-4 w-4 text-slate-400 dark:text-slate-500" />
            {{ $e->eventType?->name ?? '—' }}
        </li>
        <li class="flex items-center gap-2">
            <x-nexus.glyph name="map-pin" class="h-4 w-4 text-slate-400 dark:text-slate-500" />
            {{ $place ?? '—' }}
        </li>
        @if ($attendant)
            <li class="flex items-center gap-2">
                <x-nexus.glyph name="person" class="h-4 w-4 text-slate-400 dark:text-slate-500" />
                {{ $attendant }}
            </li>
        @endif
    </ul>
    @if ($past || $e->include_on_baptism_list || $e->whatsapp_enabled || $e->isRescheduledOccurrence())
        <div class="mt-2 flex flex-wrap items-center gap-2">
            @if ($past)
                <x-ui.badge tone="neutral">Já passou</x-ui.badge>
            @endif
            @if ($e->include_on_baptism_list)
                <x-ui.badge tone="info" class="gap-1"><x-nexus.glyph name="document" class="h-3.5 w-3.5" />Boletim</x-ui.badge>
            @endif
            @if ($e->whatsapp_enabled)
                <x-ui.badge tone="success" class="gap-1"><x-nexus.glyph name="chat" class="h-3.5 w-3.5" />WhatsApp</x-ui.badge>
            @endif
            @if ($e->isRescheduledOccurrence())
                <x-ui.badge tone="warning">Remarcada (era {{ $e->recurrence_original_starts_at->timezone(config('app.timezone'))->format('d/m') }})</x-ui.badge>
            @endif
        </div>
    @endif
    @canany(['respond', 'update'], $e)
        <div class="-mx-2 mt-2 flex flex-wrap gap-1 border-t border-slate-100 px-0 pt-1 dark:border-slate-800" data-tour="agenda-row-actions">
            @include('livewire.agenda.partials.event-row-actions', ['e' => $e])
        </div>
    @endcanany
</article>
