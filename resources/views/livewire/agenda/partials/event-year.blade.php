@php
    $chart = $yearChart ?? 'calendario';
    $yearMonths = $yearMonths ?? [];
    $yearColumns = $yearBoard ?? [];
    $yearRows = $yearTable ?? [];
    $gantt = $yearGantt ?? ['conflictCount' => 0, 'cards' => [], 'months' => [], 'todayPct' => null, 'lanes' => []];
    $cronograma = $yearCronograma ?? ['months' => [], 'todayPct' => null, 'rows' => []];
    $planejamento = $yearPlanejamento ?? ['months' => [], 'todayPct' => null, 'rows' => []];
    $totalCards = collect($yearColumns)->sum(fn ($col) => count($col['cards'] ?? []));
    $conflictCount = (int) ($gantt['conflictCount'] ?? 0);
@endphp

<div class="space-y-3">
    @if ($chart === 'calendario')
        @php
            $yearEventTotal = collect($yearMonths)->sum('eventCount');
            $yearBusyDays = collect($yearMonths)->sum('busyDays');
        @endphp
        <div class="space-y-3" role="region" aria-label="Calendário anual">
            @if ($result->entries()->isEmpty())
                <x-nexus.empty-state
                    title="Nenhum evento neste ano"
                    description="O calendário anual mostra a quantidade de eventos por dia."
                    :href="$canCreate ? route('agenda.events.create') : null"
                    action-label="Novo evento"
                />
            @else
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600 dark:text-slate-300">
                    <p>
                        <span class="font-semibold text-slate-900 dark:text-slate-100">{{ $yearEventTotal }}</span>
                        evento{{ $yearEventTotal === 1 ? '' : 's' }} no ano ·
                        <span class="font-semibold text-slate-900 dark:text-slate-100">{{ $yearBusyDays }}</span>
                        dia{{ $yearBusyDays === 1 ? '' : 's' }} com agenda
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Número no dia = quantidade. Clique no dia para abrir a Agenda; Abrir mês vai ao calendário mensal.</p>
                </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                @foreach ($yearMonths as $month)
                    <section class="rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-950" aria-labelledby="year-cal-{{ $month['month'] }}">
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <h3 id="year-cal-{{ $month['month'] }}" class="text-sm font-semibold capitalize text-slate-900 dark:text-slate-100">{{ $month['name'] }}</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    @if ($month['eventCount'] > 0)
                                        {{ $month['eventCount'] }} evento{{ $month['eventCount'] === 1 ? '' : 's' }}
                                        · {{ $month['busyDays'] }} dia{{ $month['busyDays'] === 1 ? '' : 's' }}
                                    @else
                                        Sem eventos
                                    @endif
                                </p>
                            </div>
                            <button
                                type="button"
                                wire:click="openMonth('{{ $month['cursor'] }}')"
                                class="inline-flex min-h-11 shrink-0 items-center rounded-lg px-2 text-xs font-semibold text-primary-700 hover:bg-primary-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-primary-300 dark:hover:bg-primary-950"
                            >Abrir mês</button>
                        </div>
                        <table class="w-full table-fixed border-collapse text-[10px]">
                            <caption class="sr-only">{{ $month['name'] }} — {{ $month['eventCount'] }} eventos</caption>
                            <thead>
                                <tr class="text-slate-500 dark:text-slate-400">
                                    @foreach (['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'] as $name)
                                        <th class="px-0.5 py-1 text-center font-semibold">{{ $name }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($month['weeks'] as $week)
                                    <tr>
                                        @foreach ($week as $day)
                                            @php
                                                $heat = match (true) {
                                                    $day['count'] >= 4 => 'bg-primary-100 text-primary-900 dark:bg-primary-900/50 dark:text-primary-100',
                                                    $day['count'] === 3 => 'bg-primary-50 text-primary-800 dark:bg-primary-950/60 dark:text-primary-200',
                                                    $day['count'] === 2 => 'bg-primary-50/80 text-primary-800 dark:bg-primary-950/40 dark:text-primary-200',
                                                    $day['count'] === 1 => 'bg-slate-50 text-slate-800 dark:bg-slate-900 dark:text-slate-100',
                                                    default => '',
                                                };
                                                if (! empty($day['isPast'])) {
                                                    $heat = $day['count'] > 0 ? 'bg-slate-100 dark:bg-slate-900' : '';
                                                }
                                                $tone = match (true) {
                                                    ! empty($day['isPast']) => 'text-slate-400 dark:text-slate-500',
                                                    $day['hasPending'] => 'text-amber-800 dark:text-amber-200',
                                                    $day['hasDraft'] => 'text-slate-500',
                                                    default => 'text-slate-800 dark:text-slate-100',
                                                };
                                                $tipParts = [];
                                                if ($day['inMonth'] && $day['count'] > 0) {
                                                    $tipParts[] = $day['count'].' evento'.($day['count'] === 1 ? '' : 's');
                                                    foreach ($day['titles'] as $t) {
                                                        $tipParts[] = '· '.$t;
                                                    }
                                                    if ($day['count'] > count($day['titles'])) {
                                                        $tipParts[] = '· +'.($day['count'] - count($day['titles'])).' mais';
                                                    }
                                                }
                                                $tip = $day['inMonth'] ? ($day['date'].(count($tipParts) ? ' — '.implode(' ', $tipParts) : '')) : '';
                                            @endphp
                                            <td class="px-0.5 py-0.5 text-center align-middle {{ $day['inMonth'] ? $tone : 'text-slate-300 dark:text-slate-700' }} {{ $day['isToday'] ? 'rounded-md ring-1 ring-inset ring-primary-500' : '' }}">
                                                <button
                                                    type="button"
                                                    @disabled(! $day['inMonth'])
                                                    wire:click="openDay('{{ $day['date'] }}')"
                                                    class="mx-auto flex min-h-11 w-full flex-col items-center justify-center gap-0.5 rounded-md px-0.5 py-0.5 disabled:cursor-default {{ $day['inMonth'] && $day['count'] > 0 ? $heat.' hover:ring-1 hover:ring-primary-400' : '' }}"
                                                    title="{{ $tip }}"
                                                    aria-label="{{ $day['inMonth'] ? ($day['count'] > 0 ? $day['count'].' evento'.($day['count'] === 1 ? '' : 's').' em '.$day['date'] : 'Abrir agenda em '.$day['date']) : '' }}"
                                                >
                                                    <span class="leading-none font-semibold">{{ $day['day'] }}</span>
                                                    @if ($day['inMonth'] && $day['count'] > 0)
                                                        <span @class(['leading-none text-[9px] font-bold tabular-nums', 'text-primary-700 dark:text-primary-300' => empty($day['isPast']), 'text-slate-400 dark:text-slate-500' => ! empty($day['isPast'])])>{{ $day['count'] }}</span>
                                                    @else
                                                        <span class="h-2.5" aria-hidden="true"></span>
                                                    @endif
                                                </button>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </section>
                @endforeach
            </div>
            @endif
        </div>
    @elseif ($chart === 'board')
        @if ($totalCards === 0)
            <x-nexus.empty-state
                title="Nenhum evento neste ano"
                description="Ajuste a pesquisa, o tipo ou o canal, ou mude o ano."
                :href="$canCreate ? route('agenda.events.create') : null"
                action-label="Novo evento"
            />
        @else
            <p class="text-sm text-slate-600 dark:text-slate-300">
                Quadros por mês. Scroll horizontal; clique no cartão para editar.
            </p>

        <div class="overflow-x-auto pb-2" role="region" aria-label="Quadros anuais por mês">
            <div class="flex min-w-max gap-3">
                @foreach ($yearColumns as $column)
                    <section
                        class="flex w-72 shrink-0 flex-col rounded-xl border border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-900/60 {{ $column['isCurrent'] ? 'ring-2 ring-primary-500' : '' }}"
                        aria-labelledby="year-board-{{ $column['month'] }}"
                    >
                        <header class="sticky top-0 z-[1] flex items-center justify-between gap-2 rounded-t-xl border-b border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-900">
                            <div class="min-w-0">
                                <h3 id="year-board-{{ $column['month'] }}" class="truncate text-sm font-semibold capitalize text-slate-900 dark:text-slate-100">{{ $column['name'] }}</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ count($column['cards']) }} {{ count($column['cards']) === 1 ? 'evento' : 'eventos' }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                @if ($canCreate)
                                    <button
                                        type="button"
                                        wire:click="openQuickCreate('{{ $column['cursor'] }}')"
                                        class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-lg text-primary-700 hover:bg-primary-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-primary-300 dark:hover:bg-primary-950"
                                        title="Novo evento em {{ $column['name'] }}"
                                        aria-label="Novo evento em {{ $column['name'] }}"
                                    >+</button>
                                @endif
                                <button
                                    type="button"
                                    wire:click="openMonth('{{ $column['cursor'] }}')"
                                    class="inline-flex min-h-9 items-center rounded-lg px-2 text-xs font-semibold text-slate-700 hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-200 dark:hover:bg-slate-950"
                                >Mês</button>
                            </div>
                        </header>

                        <div class="flex max-h-[70vh] flex-col gap-2 overflow-y-auto p-2">
                            @forelse ($column['cards'] as $card)
                                @php $past = ! empty($card['past']); @endphp
                                <article @class([
                                    'rounded-lg border p-3',
                                    'border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-950' => ! $past,
                                    'border-slate-200 bg-slate-100 dark:border-slate-800 dark:bg-slate-900' => $past,
                                ])>
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $card['day'] }} · {{ $card['time'] }}</p>
                                        @if ($past)
                                            <x-ui.badge tone="neutral">Já passou</x-ui.badge>
                                        @elseif ($card['status'])
                                            <x-ui.badge :tone="$card['statusTone']">{{ $card['status'] }}</x-ui.badge>
                                        @endif
                                    </div>
                                    @if (! empty($canUpdate[$card['editId']]))
                                        <button
                                            type="button"
                                            wire:click="openQuickEdit({{ (int) $card['editId'] }})"
                                            @class([
                                                'mt-1 w-full text-left text-sm hover:text-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:text-primary-300',
                                                'font-semibold text-slate-900 dark:text-slate-100' => ! $past,
                                                'font-medium text-slate-500 dark:text-slate-400' => $past,
                                            ])
                                        >{{ $card['title'] }}</button>
                                    @else
                                        <p @class(['mt-1 text-sm', 'font-semibold text-slate-900 dark:text-slate-100' => ! $past, 'font-medium text-slate-500 dark:text-slate-400' => $past])>{{ $card['title'] }}</p>
                                    @endif
                                    <p class="mt-1 truncate text-xs text-slate-600 dark:text-slate-300">{{ $card['type'] }} · {{ $card['place'] }}</p>
                                </article>
                            @empty
                                <p class="px-1 py-6 text-center text-xs text-slate-500 dark:text-slate-400">Sem eventos</p>
                            @endforelse
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
        @endif
    @elseif ($chart === 'table')
        <div class="space-y-3" role="region" aria-label="Tabela anual de eventos">
            @if ($yearRows === [])
                <x-nexus.empty-state
                    title="Nenhum evento neste ano"
                    description="A tabela lista todas as ocorrências do ano em linhas."
                    :href="$canCreate ? route('agenda.events.create') : null"
                    action-label="Novo evento"
                />
            @else
                <p class="text-sm text-slate-600 dark:text-slate-300">
                    Tabela do ano: {{ count($yearRows) }} {{ count($yearRows) === 1 ? 'linha' : 'linhas' }}. Clique no título para editar.
                </p>
                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                    <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                        <thead class="bg-slate-50 dark:bg-slate-900">
                            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                                <th class="px-3 py-3">Data</th>
                                <th class="px-3 py-3">Hora</th>
                                <th class="px-3 py-3">Evento</th>
                                <th class="px-3 py-3">Tipo</th>
                                <th class="px-3 py-3">Local</th>
                                <th class="px-3 py-3">Situação</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white dark:divide-slate-800 dark:bg-slate-950">
                            @foreach ($yearRows as $row)
                                <tr class="align-top">
                                    <td class="whitespace-nowrap px-3 py-2.5 text-slate-700 dark:text-slate-200">{{ $row['dateLabel'] }}</td>
                                    <td class="whitespace-nowrap px-3 py-2.5 font-semibold text-slate-800 dark:text-slate-100">{{ $row['time'] }}</td>
                                    <td class="px-3 py-2.5">
                                        @if (! empty($canUpdate[$row['editId']]))
                                            <button type="button" wire:click="openQuickEdit({{ (int) $row['editId'] }})" class="text-left font-semibold text-primary-700 hover:underline dark:text-primary-300">{{ $row['title'] }}</button>
                                        @else
                                            <span class="font-semibold text-slate-900 dark:text-slate-100">{{ $row['title'] }}</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ $row['type'] }}</td>
                                    <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ $row['place'] }}</td>
                                    <td class="px-3 py-2.5">
                                        @if ($row['status'])
                                            <x-ui.badge :tone="$row['statusTone']">{{ $row['status'] }}</x-ui.badge>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @elseif ($chart === 'gantt')
        <div class="space-y-4" role="region" aria-label="Conflitos de horário no mesmo local">
            @if ($conflictCount === 0)
                <x-nexus.empty-state
                    title="Nenhum conflito neste ano"
                    description="Só contam sobreposições no mesmo local ou na mesma sala. Cultos em casas diferentes no mesmo horário não aparecem aqui."
                />
            @else
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.badge tone="danger">{{ $conflictCount }} {{ $conflictCount === 1 ? 'conflito' : 'conflitos' }}</x-ui.badge>
                    <p class="text-sm text-slate-600 dark:text-slate-300">Conflitos: horários sobrepostos no mesmo local ou sala.</p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($gantt['cards'] as $card)
                        @php $past = ! empty($card['past']); @endphp
                        <article @class([
                            'rounded-xl border p-4',
                            'border-rose-200 bg-white shadow-sm dark:border-rose-900 dark:bg-slate-950' => ! $past,
                            'border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-900/40' => $past,
                        ])>
                            <div class="flex items-start justify-between gap-2">
                                <p @class(['text-xs font-semibold uppercase tracking-wide', 'text-rose-700 dark:text-rose-300' => ! $past, 'text-slate-500 dark:text-slate-400' => $past])>{{ $card['place'] }}</p>
                                @if ($past)
                                    <x-ui.badge tone="neutral">Já passou</x-ui.badge>
                                @else
                                    <x-ui.badge tone="danger">Conflito</x-ui.badge>
                                @endif
                            </div>
                            <p class="mt-1 text-xs font-medium text-slate-500 dark:text-slate-400">{{ $card['when'] }}</p>
                            <div class="mt-3 space-y-2">
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-900">
                                    <p class="text-[11px] font-semibold text-slate-500">{{ $card['leftTime'] }} · {{ $card['leftPlace'] }}</p>
                                    @if (! empty($canUpdate[$card['leftEditId']]))
                                        <button type="button" wire:click="openQuickEdit({{ (int) $card['leftEditId'] }})" class="text-left text-sm font-semibold text-slate-900 hover:text-primary-700 dark:text-slate-100">{{ $card['leftTitle'] }}</button>
                                    @else
                                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $card['leftTitle'] }}</p>
                                    @endif
                                </div>
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-900">
                                    <p class="text-[11px] font-semibold text-slate-500">{{ $card['rightTime'] }} · {{ $card['rightPlace'] }}</p>
                                    @if (! empty($canUpdate[$card['rightEditId']]))
                                        <button type="button" wire:click="openQuickEdit({{ (int) $card['rightEditId'] }})" class="text-left text-sm font-semibold text-slate-900 hover:text-primary-700 dark:text-slate-100">{{ $card['rightTitle'] }}</button>
                                    @else
                                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $card['rightTitle'] }}</p>
                                    @endif
                                </div>
                            </div>
                            <button type="button" wire:click="openMonth('{{ $card['date'] }}')" class="mt-3 text-xs font-semibold text-primary-700 hover:underline dark:text-primary-300">Abrir mês</button>
                        </article>
                    @endforeach
                </div>

                @if (($gantt['lanes'] ?? []) !== [])
                    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                        <div class="min-w-[960px]">
                            <div class="grid grid-cols-[12rem_1fr] border-b border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-900">
                                <div class="px-3 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300">Dia</div>
                                <div class="relative h-10">
                                    @foreach ($gantt['months'] as $month)
                                        <button
                                            type="button"
                                            wire:click="openMonth('{{ $month['cursor'] }}')"
                                            class="absolute top-0 flex h-full items-center justify-center border-l border-slate-200 text-[11px] font-semibold uppercase text-slate-600 hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 dark:border-slate-800 dark:text-slate-300 dark:hover:bg-slate-950"
                                            style="left: {{ $month['left'] }}%; width: {{ $month['width'] }}%;"
                                        >{{ $month['label'] }}</button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="max-h-[50vh] overflow-y-auto">
                                @foreach ($gantt['lanes'] as $lane)
                                    <div class="grid grid-cols-[12rem_1fr] border-b border-slate-100 dark:border-slate-800">
                                        <div class="px-3 py-2">
                                            <p class="truncate text-sm font-medium text-slate-800 dark:text-slate-100" title="{{ $lane['label'] }}">{{ $lane['label'] }}</p>
                                            <p class="text-[11px] text-rose-700 dark:text-rose-300">{{ $lane['conflictCount'] }} conflito(s)</p>
                                        </div>
                                        <div class="relative h-12 bg-[linear-gradient(to_right,rgba(148,163,184,0.15)_1px,transparent_1px)] bg-[length:calc(100%/12)_100%]">
                                            @if ($gantt['todayPct'] !== null)
                                                <div class="pointer-events-none absolute inset-y-0 z-[1] w-px bg-rose-500" style="left: {{ $gantt['todayPct'] }}%;" aria-hidden="true"></div>
                                            @endif
                                            @foreach ($lane['bars'] as $bar)
                                                @php
                                                    $barClass = match (true) {
                                                        ! empty($bar['past']) => 'bg-slate-400 dark:bg-slate-600',
                                                        $bar['conflicts'] => 'bg-rose-600 ring-2 ring-rose-300',
                                                        default => 'bg-slate-400 opacity-70',
                                                    };
                                                @endphp
                                                @if (! empty($canUpdate[$bar['editId']]))
                                                    <button
                                                        type="button"
                                                        wire:click="openQuickEdit({{ (int) $bar['editId'] }})"
                                                        class="absolute top-2.5 z-[2] h-7 overflow-hidden rounded-md px-1 text-left text-[10px] font-semibold leading-7 text-white {{ $barClass }}"
                                                        style="left: {{ $bar['left'] }}%; width: {{ $bar['width'] }}%;"
                                                        title="{{ $bar['date'] }} {{ $bar['time'] }} · {{ $bar['title'] }}{{ $bar['conflicts'] ? ' · CONFLITO' : '' }}"
                                                    >
                                                        <span class="block truncate">{{ $bar['title'] }}</span>
                                                    </button>
                                                @else
                                                    <div
                                                        class="absolute top-2.5 z-[2] h-7 overflow-hidden rounded-md px-1 text-[10px] font-semibold leading-7 text-white {{ $barClass }}"
                                                        style="left: {{ $bar['left'] }}%; width: {{ $bar['width'] }}%;"
                                                        title="{{ $bar['date'] }} {{ $bar['time'] }} · {{ $bar['title'] }}{{ $bar['conflicts'] ? ' · CONFLITO' : '' }}"
                                                    >
                                                        <span class="block truncate">{{ $bar['title'] }}</span>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            @endif
        </div>
    @elseif ($chart === 'cronograma')
        @php $hasCronograma = ($cronograma['rows'] ?? []) !== []; @endphp
        <div class="space-y-3" role="region" aria-label="Cronograma anual">
            @if (! $hasCronograma)
                <x-nexus.empty-state
                    title="Nenhum evento neste ano"
                    description="O cronograma coloca os cartões no eixo do tempo (jan–dez)."
                    :href="$canCreate ? route('agenda.events.create') : null"
                    action-label="Novo evento"
                />
            @else
                <p class="text-sm text-slate-600 dark:text-slate-300">
                    Cronograma: cada linha é uma série; os cartões marcam as datas no ano. Clique no cartão para editar.
                </p>

            <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                <div class="min-w-[1100px]">
                    <div class="grid grid-cols-[15rem_1fr] border-b border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-900">
                        <div class="px-3 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300">Evento</div>
                        <div class="relative h-10">
                            @foreach ($cronograma['months'] as $month)
                                <button
                                    type="button"
                                    wire:click="openMonth('{{ $month['cursor'] }}')"
                                    class="absolute top-0 flex h-full items-center justify-center border-l border-slate-200 text-[11px] font-semibold uppercase text-slate-600 hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 dark:border-slate-800 dark:text-slate-300 dark:hover:bg-slate-950"
                                    style="left: {{ $month['left'] }}%; width: {{ $month['width'] }}%;"
                                >{{ $month['label'] }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div class="max-h-[70vh] overflow-y-auto">
                        @forelse ($cronograma['rows'] as $row)
                            <div class="grid grid-cols-[15rem_1fr] border-b border-slate-100 dark:border-slate-800">
                                <div class="flex items-center truncate px-3 py-2 text-sm font-medium text-slate-800 dark:text-slate-100" title="{{ $row['title'] }}">
                                    {{ $row['title'] }}
                                </div>
                                <div class="relative min-h-[3.25rem] bg-[linear-gradient(to_right,rgba(148,163,184,0.12)_1px,transparent_1px)] bg-[length:calc(100%/12)_100%] py-2">
                                    @if ($cronograma['todayPct'] !== null)
                                        <div class="pointer-events-none absolute inset-y-0 z-[1] w-px bg-rose-500" style="left: {{ $cronograma['todayPct'] }}%;" aria-hidden="true"></div>
                                    @endif
                                    @foreach ($row['cards'] as $card)
                                        @php
                                            $past = ! empty($card['past']);
                                            $cardTone = $past
                                                ? 'border-slate-200 bg-slate-100 dark:border-slate-800 dark:bg-slate-900'
                                                : 'border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-950';
                                            $cardText = $past
                                                ? 'font-medium text-slate-400 dark:text-slate-500'
                                                : 'font-semibold text-slate-800 dark:text-slate-100';
                                            $cardTitle = $card['date'].' '.$card['time'].' · '.$card['title'].($past ? ' · Já passou' : '');
                                        @endphp
                                        @if (! empty($canUpdate[$card['editId']]))
                                            <button
                                                type="button"
                                                wire:click="openQuickEdit({{ (int) $card['editId'] }})"
                                                class="absolute top-2 z-[2] flex h-9 min-w-[4.5rem] items-center overflow-hidden rounded-lg border px-2 text-left hover:border-primary-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 {{ $cardTone }}"
                                                style="left: {{ $card['left'] }}%; width: {{ max($card['width'], 3.5) }}%;"
                                                title="{{ $cardTitle }}"
                                            >
                                                <span class="block truncate text-[11px] {{ $cardText }}">{{ $card['day'] }} · {{ $card['title'] }}</span>
                                            </button>
                                        @else
                                            <div
                                                class="absolute top-2 z-[2] flex h-9 min-w-[4.5rem] items-center overflow-hidden rounded-lg border px-2 {{ $cardTone }}"
                                                style="left: {{ $card['left'] }}%; width: {{ max($card['width'], 3.5) }}%;"
                                                title="{{ $cardTitle }}"
                                            >
                                                <span class="block truncate text-[11px] {{ $cardText }}">{{ $card['day'] }} · {{ $card['title'] }}</span>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="px-3 py-8 text-sm text-slate-500 dark:text-slate-400">Sem cartões no cronograma.</p>
                        @endforelse
                    </div>
                </div>
            </div>
            @endif
        </div>
    @else
        @php $hasPlanejamento = ($planejamento['rows'] ?? []) !== []; @endphp
        <div class="space-y-3" role="region" aria-label="Planejamento anual em Gantt">
            @if (! $hasPlanejamento)
                <x-nexus.empty-state
                    title="Nenhum evento neste ano"
                    description="O planejamento mostra o gráfico Gantt do ano para organizar a agenda."
                    :href="$canCreate ? route('agenda.events.create') : null"
                    action-label="Novo evento"
                />
            @else
                <div class="flex flex-wrap items-center gap-3 text-sm text-slate-600 dark:text-slate-300">
                    <p>Planejamento: gráfico Gantt do ano (barras por ocorrência). Clique na barra para editar.</p>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-primary-600"></span> Publicado</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-amber-500"></span> Pendente</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-slate-400"></span> Rascunho</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-slate-200 ring-1 ring-inset ring-slate-300 dark:bg-slate-800 dark:ring-slate-700"></span> Já passou</span>
                </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                <div class="min-w-[1100px]">
                    <div class="grid grid-cols-[16rem_1fr] border-b border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-900">
                        <div class="px-3 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300">Série / evento</div>
                        <div class="relative h-10">
                            @foreach ($planejamento['months'] as $month)
                                <button
                                    type="button"
                                    wire:click="openMonth('{{ $month['cursor'] }}')"
                                    class="absolute top-0 flex h-full items-center justify-center border-l border-slate-200 text-[11px] font-semibold uppercase text-slate-600 hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 dark:border-slate-800 dark:text-slate-300 dark:hover:bg-slate-950"
                                    style="left: {{ $month['left'] }}%; width: {{ $month['width'] }}%;"
                                >{{ $month['label'] }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="max-h-[70vh] overflow-y-auto">
                        @forelse ($planejamento['rows'] as $row)
                            <div class="grid grid-cols-[16rem_1fr] border-b border-slate-100 dark:border-slate-800">
                                <div class="px-3 py-2">
                                    <p class="truncate text-sm font-medium text-slate-800 dark:text-slate-100" title="{{ $row['title'] }}">{{ $row['title'] }}</p>
                                    <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $row['type'] }}</p>
                                </div>
                                <div class="relative h-12 bg-[linear-gradient(to_right,rgba(148,163,184,0.15)_1px,transparent_1px)] bg-[length:calc(100%/12)_100%]">
                                    @if ($planejamento['todayPct'] !== null)
                                        <div class="pointer-events-none absolute inset-y-0 z-[1] w-px bg-rose-500" style="left: {{ $planejamento['todayPct'] }}%;" aria-hidden="true"></div>
                                    @endif
                                    @foreach ($row['bars'] as $bar)
                                        @if (! empty($canUpdate[$bar['editId']]))
                                            <button
                                                type="button"
                                                wire:click="openQuickEdit({{ (int) $bar['editId'] }})"
                                                class="absolute top-2.5 z-[2] h-7 overflow-hidden rounded-md px-1 text-left text-[10px] font-semibold leading-7 shadow-sm hover:brightness-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 {{ $bar['tone'] }}"
                                                style="left: {{ $bar['left'] }}%; width: {{ max($bar['width'], 0.5) }}%;"
                                                title="{{ $bar['date'] }} {{ $bar['time'] }} · {{ $bar['title'] }}{{ $bar['status'] ? ' · '.$bar['status'] : '' }}{{ ! empty($bar['past']) ? ' · Já passou' : '' }}"
                                            >
                                                <span class="block truncate">{{ $bar['title'] }}</span>
                                            </button>
                                        @else
                                            <div
                                                class="absolute top-2.5 z-[2] h-7 overflow-hidden rounded-md px-1 text-[10px] font-semibold leading-7 {{ $bar['tone'] }}"
                                                style="left: {{ $bar['left'] }}%; width: {{ max($bar['width'], 0.5) }}%;"
                                                title="{{ $bar['date'] }} {{ $bar['time'] }} · {{ $bar['title'] }}{{ $bar['status'] ? ' · '.$bar['status'] : '' }}{{ ! empty($bar['past']) ? ' · Já passou' : '' }}"
                                            >
                                                <span class="block truncate">{{ $bar['title'] }}</span>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="px-3 py-8 text-sm text-slate-500 dark:text-slate-400">Sem barras de planejamento.</p>
                        @endforelse
                    </div>
                </div>
            </div>
            @endif
        </div>
    @endif
</div>
