<x-ui.card>
    <div class="-m-5 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
            <caption class="sr-only">Eventos da agenda</caption>
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-600 dark:bg-slate-900 dark:text-slate-300">
                <tr>
                    <th class="px-4 py-3">Data</th>
                    <th class="px-4 py-3">Título</th>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3">Local</th>
                    <th class="px-4 py-3">Quem atende</th>
                    <th class="px-4 py-3">Canais</th>
                    <th class="px-4 py-3">Situação</th>
                    <th class="px-4 py-3 text-right">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($events as $e)
                    @php
                        $past = ($listMode ?? '') === 'series' ? $e->seriesHasEnded() : $e->hasEnded();
                        $muted = $past ? 'text-slate-400 dark:text-slate-500' : 'text-slate-600 dark:text-slate-300';
                        $startsAt = $e->starts_at->timezone(config('app.timezone'));
                        $place = $e->meetingRoom?->name ?? $e->location?->name;
                        $attendant = $e->attendantLabel();
                    @endphp
                    <tr wire:key="ev-{{ $e->id }}" @class(['transition hover:bg-slate-50/70 dark:hover:bg-slate-900/40', 'bg-slate-50 text-slate-500 dark:bg-slate-900/40 dark:text-slate-400' => $past])>
                        <td class="whitespace-nowrap px-4 py-3">
                            <div @class(['font-semibold tabular-nums', 'text-slate-900 dark:text-slate-100' => ! $past, 'text-slate-400 dark:text-slate-500' => $past])>{{ $startsAt->format('d/m/Y') }}</div>
                            <div class="mt-0.5 inline-flex items-center gap-1 text-xs tabular-nums {{ $muted }}">
                                <x-nexus.glyph name="clock" class="h-3.5 w-3.5" />
                                {{ $startsAt->format('H:i') }}
                            </div>
                        </td>
                        <td @class(['px-4 py-3', 'font-medium text-slate-900 dark:text-slate-100' => ! $past])>{{ $e->displayTitle() }}@if ($past) <x-ui.badge tone="neutral" class="ml-2">Já passou</x-ui.badge>@endif</td>
                        <td class="px-4 py-3 {{ $muted }}">
                            @if ($e->eventType)
                                <span class="inline-flex items-center gap-1.5"><x-nexus.glyph name="tag" class="h-4 w-4 text-slate-400 dark:text-slate-500" />{{ $e->eventType->name }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3 {{ $muted }}">
                            @if ($place)
                                <span class="inline-flex items-center gap-1.5"><x-nexus.glyph name="map-pin" class="h-4 w-4 text-slate-400 dark:text-slate-500" />{{ $place }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3 {{ $muted }}">
                            @if ($attendant)
                                <span class="inline-flex items-center gap-1.5"><x-nexus.glyph name="person" class="h-4 w-4 text-slate-400 dark:text-slate-500" />{{ $attendant }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @if ($e->include_on_baptism_list)
                                    <x-ui.badge tone="info" class="gap-1"><x-nexus.glyph name="document" class="h-3.5 w-3.5" />Boletim</x-ui.badge>
                                @endif
                                @if ($e->whatsapp_enabled)
                                    <x-ui.badge tone="success" class="gap-1"><x-nexus.glyph name="chat" class="h-3.5 w-3.5" />WhatsApp</x-ui.badge>
                                @endif
                                @if (! $e->include_on_baptism_list && ! $e->whatsapp_enabled)
                                    <span class="text-slate-500">—</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                <x-ui.badge :tone="$e->effectiveStatusTone()">{{ $e->effectiveStatusLabel() }}</x-ui.badge>
                                @if ($e->isRescheduledOccurrence())
                                    <x-ui.badge tone="warning">Remarcada (era {{ $e->recurrence_original_starts_at->timezone(config('app.timezone'))->format('d/m') }})</x-ui.badge>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex flex-wrap justify-end gap-1" data-tour="agenda-row-actions">
                                @include('livewire.agenda.partials.event-row-actions', ['e' => $e])
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-ui.card>
