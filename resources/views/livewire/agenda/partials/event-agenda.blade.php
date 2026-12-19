@if ($agendaDays === [] && ($agendaTotalDays ?? 0) === 0)
    <x-nexus.empty-state
        title="Nenhum evento neste período"
        description="Ajuste a pesquisa, o tipo ou o canal, ou mude o mês."
        :href="$canCreate ? route('agenda.events.create') : null"
        action-label="Novo evento"
    />
@else
    <div class="space-y-6">
        @foreach ($agendaDays as $day)
            <section>
                <div class="sticky top-0 z-10 flex items-center justify-between gap-2 bg-white/95 py-2 max-md:top-16 dark:bg-slate-950/95">
                    <h2 class="text-sm font-semibold text-slate-900 first-letter:uppercase dark:text-slate-100">{{ $day['heading'] }}</h2>
                    @if ($canCreate)
                        <button
                            type="button"
                            wire:click="openQuickCreate('{{ $day['date'] }}')"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-3 text-sm font-semibold text-primary-700 hover:bg-primary-50 dark:border-slate-700 dark:text-primary-300 dark:hover:bg-primary-950"
                        >{{ __('Adicionar') }}</button>
                    @endif
                </div>
                @if (! empty($holidaysByDate[$day['date']] ?? []))
                    <p class="text-xs font-semibold text-amber-800 dark:text-amber-200">{{ implode(' · ', $holidaysByDate[$day['date']]) }}</p>
                @endif
                <div class="space-y-2">
                    @foreach ($day['events'] as $event)
                        @php $past = ! empty($event['past']); @endphp
                        <article @class([
                            'rounded-xl border px-3 py-3 text-sm',
                            'border-slate-200 dark:border-slate-800' => ! $past,
                            'border-slate-100 bg-slate-50 text-slate-500 dark:border-slate-900 dark:bg-slate-900/40 dark:text-slate-400' => $past,
                        ])>
                            <div @class(['font-semibold' => ! $past, 'font-medium' => $past])>
                                @if (! empty($canUpdate[$event['editId']]))
                                    <button type="button" wire:click="openQuickEdit({{ (int) $event['eventId'] }})" @class(['text-left hover:underline', 'text-primary-700 dark:text-primary-300' => ! $past, 'text-slate-500 dark:text-slate-400' => $past])>{{ $event['time'] }} {{ $event['title'] }}</button>
                                @else
                                    {{ $event['time'] }} {{ $event['title'] }}
                                @endif
                                @if ($past)
                                    <x-ui.badge tone="neutral" class="ml-2">Já passou</x-ui.badge>
                                @endif
                                @if (! empty($event['rescheduled']))
                                    <x-ui.badge tone="warning" class="ml-2">Remarcada</x-ui.badge>
                                @endif
                                @if ($event['status'])
                                    <x-ui.badge :tone="$event['status'] === 'Pendente' ? 'warning' : 'neutral'" class="ml-2">{{ $event['status'] }}</x-ui.badge>
                                @endif
                            </div>
                            <p @class(['mt-1', 'text-slate-600 dark:text-slate-300' => ! $past])>
                                {{ $event['type'] }} · {{ $event['place'] }} · {{ $event['attendant'] }}
                                @if ($event['channels'] !== [])
                                    · {{ implode(', ', $event['channels']) }}
                                @endif
                            </p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    @if (($agendaTotalPages ?? 1) > 1)
        <footer class="mt-6 flex flex-col gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800" aria-label="Paginação da agenda">
            <p class="text-sm text-slate-600 dark:text-slate-300">
                Dias {{ $agendaFrom }}–{{ $agendaTo }} de {{ $agendaTotalDays }} com eventos
                · página {{ $agendaPageCurrent }} de {{ $agendaTotalPages }}
            </p>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    wire:click="gotoAgendaPage({{ max(1, $agendaPageCurrent - 1) }})"
                    @disabled($agendaPageCurrent <= 1)
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100"
                >Anterior</button>
                @for ($page = 1; $page <= $agendaTotalPages; $page++)
                    @if ($page === 1 || $page === $agendaTotalPages || abs($page - $agendaPageCurrent) <= 1)
                        <button
                            type="button"
                            wire:click="gotoAgendaPage({{ $page }})"
                            aria-current="{{ $page === $agendaPageCurrent ? 'page' : 'false' }}"
                            class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl px-3 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 {{ $page === $agendaPageCurrent ? 'bg-primary-600 text-white' : 'border border-slate-200 bg-white text-slate-800 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100' }}"
                        >{{ $page }}</button>
                    @elseif (abs($page - $agendaPageCurrent) === 2)
                        <span class="inline-flex min-h-11 items-center px-1 text-slate-400" aria-hidden="true">…</span>
                    @endif
                @endfor
                <button
                    type="button"
                    wire:click="gotoAgendaPage({{ min($agendaTotalPages, $agendaPageCurrent + 1) }})"
                    @disabled($agendaPageCurrent >= $agendaTotalPages)
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100"
                >Seguinte</button>
            </div>
        </footer>
    @elseif (($agendaTotalDays ?? 0) > 0)
        <footer class="mt-6 border-t border-slate-200 pt-4 text-sm text-slate-600 dark:border-slate-800 dark:text-slate-300" aria-label="Resumo da agenda">
            {{ $agendaTotalDays }} {{ $agendaTotalDays === 1 ? 'dia' : 'dias' }} com eventos neste mês
        </footer>
    @endif
@endif
