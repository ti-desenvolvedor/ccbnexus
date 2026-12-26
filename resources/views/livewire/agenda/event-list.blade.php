<div class="space-y-4" data-tour="agenda-page">
    <div class="flex flex-wrap items-center gap-2 text-sm text-slate-600 dark:text-slate-300" data-tour="agenda-context">
        <x-nexus.glyph name="map-pin" class="h-4 w-4 text-slate-400 dark:text-slate-500" />
        <span>{{ __('Contexto:') }}</span>
        <span class="font-semibold text-slate-900 dark:text-slate-100">{{ $activeRegional?->name ?? __('todas as regionais do seu acesso') }}</span>
        <x-nexus.screen-tour id="agenda-events" />
        @if ($result->includesDrafts)
            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <x-nexus.glyph name="pencil" class="h-3.5 w-3.5" />
                Inclui rascunhos
            </span>
        @endif
    </div>

    @if (! $activeRegional)
        <x-nexus.alert tone="warning">
            Esta tela mostra todas as regionais a que tem acesso. Selecione uma regional no topo para sincronizar o calendário.
        </x-nexus.alert>
    @endif

    @if ($periodInvalid)
        <x-nexus.alert tone="danger">Período inválido.</x-nexus.alert>
    @endif

    @if ($holidayNotice !== '')
        <x-nexus.alert :tone="$holidayNoticeIsWarning ? 'warning' : 'success'">{{ $holidayNotice }}</x-nexus.alert>
    @endif

    @php
        $segTrack = 'rounded-xl border border-slate-200 bg-slate-100 p-1 dark:border-slate-800 dark:bg-slate-900';
        $segBtn = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg px-3 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500';
        $segOn = 'bg-primary-600 text-white shadow-sm';
        $segOff = 'text-slate-600 hover:bg-white/60 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/60 dark:hover:text-slate-100';
        $toolBtn = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-900 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100 dark:hover:bg-slate-900 dark:focus-visible:ring-offset-slate-950';
        $toolBtnOff = 'inline-flex min-h-11 cursor-not-allowed items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-500 dark:border-slate-800';
        $viewIcons = ['week' => 'calendar-week', 'list' => 'list', 'month' => 'grid', 'year' => 'layers'];
    @endphp

    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div role="tablist" aria-label="Vistas da agenda" data-tour="agenda-views" class="grid grid-cols-2 gap-1 sm:inline-grid sm:grid-cols-4 {{ $segTrack }}">
            @foreach (['list' => 'Lista', 'week' => 'Semana', 'month' => 'Mensal', 'year' => 'Anual'] as $key => $label)
                @php $isOn = $view === $key || ($key === 'month' && $view === 'agenda'); @endphp
                <button
                    type="button"
                    role="tab"
                    wire:click="setView('{{ $key }}')"
                    aria-selected="{{ $isOn ? 'true' : 'false' }}"
                    class="{{ $segBtn }} {{ $isOn ? $segOn : $segOff }}"
                >
                    <x-nexus.glyph :name="$viewIcons[$key]" class="h-4 w-4" />
                    {{ $label }}
                </button>
            @endforeach
        </div>
        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end" data-tour="agenda-tools">
            @if ($reportUrl)
                <a href="{{ $reportUrl }}" wire:navigate class="{{ $toolBtn }} w-full sm:w-auto" title="Gerar, revisar e aprovar o caderno de {{ $reportYear }} na Secretaria">
                    <x-nexus.glyph name="document" class="h-4 w-4 text-slate-500 dark:text-slate-400" />
                    Relatório na Secretaria
                </a>
            @endif
            @if ($canBulkDelete)
                <a href="{{ route('agenda.events.bulk-delete') }}" wire:navigate class="{{ $toolBtn }} w-full sm:w-auto" title="Buscar e excluir vários eventos de uma vez, ou achar duplicados">
                    <x-nexus.glyph name="trash" class="h-4 w-4 text-slate-500 dark:text-slate-400" />
                    Excluir em lote / duplicados
                </a>
            @endif
            @if ($canBulkEdit)
                <a href="{{ route('agenda.events.bulk-edit') }}" wire:navigate class="{{ $toolBtn }} w-full sm:w-auto" title="Marcar vários eventos e mudar de uma vez o público na lista de batismos, a estrutura ou os avisos">
                    <x-nexus.glyph name="pencil" class="h-4 w-4 text-slate-500 dark:text-slate-400" />
                    Editar em lote
                </a>
            @endif
            @if ($canCreate)
                @if ($activeRegional)
                    <button type="button" wire:click="importHolidays" wire:loading.attr="disabled" wire:target="importHolidays" title="Atualiza o ano atual e o seguinte: feriados e recorrências que fecham em 31 de dezembro. Não duplica e os feriados não entram na lista." class="{{ $toolBtn }} w-full disabled:opacity-60 sm:w-auto">
                        <x-nexus.glyph name="refresh" class="h-4 w-4 text-slate-500 dark:text-slate-400" wire:loading.remove wire:target="importHolidays" />
                        <x-nexus.glyph name="spinner" class="h-4 w-4 animate-spin text-primary-600" wire:loading wire:target="importHolidays" />
                        Sincronizar calendário
                    </button>
                @else
                    <button type="button" disabled aria-disabled="true" title="Selecione uma regional no topo para sincronizar o calendário da cidade." class="{{ $toolBtnOff }} w-full sm:w-auto">
                        <x-nexus.glyph name="refresh" class="h-4 w-4" />
                        Sincronizar calendário
                    </button>
                @endif
            @endif
        </div>
    </div>
    @if ($canCreate && $holidaySync)
        <p class="-mt-2 flex items-center gap-1.5 text-xs text-slate-600 lg:justify-end dark:text-slate-300">
            <x-nexus.glyph name="history" class="h-3.5 w-3.5 text-slate-400 dark:text-slate-500" />
            Última sincronização: {{ $holidaySync->ran_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}. Ano atual e o seguinte, uma vez por mês.
        </p>
    @endif

    @if ($showPeriod)
        <div class="flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-white p-2 shadow-sm sm:flex-row sm:items-center dark:border-slate-800/80 dark:bg-slate-950" data-tour="agenda-period">
            <div class="flex items-center gap-1">
                <button type="button" wire:click="previousPeriod" aria-label="Período anterior" title="Anterior" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl text-slate-700 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-200 dark:hover:bg-slate-900">
                    <x-nexus.glyph name="chevron-left" class="h-5 w-5" />
                    <span class="sr-only">Anterior</span>
                </button>
                <button type="button" wire:click="nextPeriod" aria-label="Período seguinte" title="Seguinte" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl text-slate-700 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-200 dark:hover:bg-slate-900">
                    <x-nexus.glyph name="chevron-right" class="h-5 w-5" />
                    <span class="sr-only">Seguinte</span>
                </button>
                <button type="button" wire:click="goToday" class="{{ $toolBtn }} ml-1 px-3">
                    <x-nexus.glyph name="calendar" class="h-4 w-4 text-slate-500 dark:text-slate-400" />
                    Hoje
                </button>
                <p class="ml-3 min-w-0 flex-1 truncate text-lg font-semibold text-slate-900 first-letter:uppercase sm:hidden dark:text-slate-100">{{ $periodLabel }}</p>
            </div>
            <p class="hidden min-w-0 flex-1 truncate text-lg font-semibold text-slate-900 first-letter:uppercase sm:block dark:text-slate-100">{{ $periodLabel }}</p>
            @if ($view === 'week')
                <div class="grid grid-cols-2 gap-1 sm:inline-grid {{ $segTrack }}" role="group" aria-label="Período do calendário">
                    <button type="button" wire:click="setCalSpan(7)" class="{{ $segBtn }} {{ (int) $calSpan === 7 ? $segOn : $segOff }}">Semana</button>
                    <button type="button" wire:click="setCalSpan(15)" class="{{ $segBtn }} {{ (int) $calSpan === 15 ? $segOn : $segOff }}">15 dias</button>
                </div>
            @endif
            @if ($view === 'list')
                <div class="flex flex-wrap items-end gap-2" role="group" aria-label="Período da lista">
                    <label class="flex flex-col text-xs font-semibold text-slate-700 dark:text-slate-200">
                        De
                        <input type="date" wire:model.live.debounce.500ms="dateFrom" class="mt-1 min-h-11 rounded-xl border border-slate-200 bg-white px-3 text-base text-slate-900 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100" />
                    </label>
                    <label class="flex flex-col text-xs font-semibold text-slate-700 dark:text-slate-200">
                        Até
                        <input type="date" wire:model.live.debounce.500ms="dateUntil" class="mt-1 min-h-11 rounded-xl border border-slate-200 bg-white px-3 text-base text-slate-900 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100" />
                    </label>
                    @if ($dateFrom !== '' || $dateUntil !== '')
                        <button type="button" wire:click="clearPeriod" class="{{ $toolBtn }} px-3">
                            <x-nexus.glyph name="undo" class="h-4 w-4 text-slate-500 dark:text-slate-400" />
                            Ano inteiro
                        </button>
                    @endif
                </div>
            @endif
        </div>
        @if ($view === 'list' && $periodError !== '')
            <x-nexus.alert tone="warning">{{ $periodError }}</x-nexus.alert>
        @endif
    @endif

    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-white p-3 shadow-sm sm:p-4 lg:flex-row lg:flex-wrap lg:items-end dark:border-slate-800/80 dark:bg-slate-950" data-tour="agenda-filters">
        <div class="w-full lg:max-w-sm lg:flex-1">
            <label for="event-search" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Buscar eventos</label>
            <div class="relative mt-1">
                <x-nexus.glyph name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 dark:text-slate-500" />
                <input id="event-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Pelo título do evento" class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-white py-2 pl-10 pr-3 text-base placeholder:text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:placeholder:text-slate-400" />
            </div>
        </div>
        @if (! ($hideSeriesToggle ?? false))
            <div>
                <span id="event-list-mode-label" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Mostrar</span>
                <div class="mt-1 grid grid-cols-2 gap-1 sm:inline-grid {{ $segTrack }}" role="group" aria-labelledby="event-list-mode-label">
                    <button type="button" wire:click="setListMode('occurrences')" class="{{ $segBtn }} {{ $listMode === 'occurrences' ? $segOn : $segOff }}">
                        <x-nexus.glyph name="calendar" class="h-4 w-4" />
                        Ocorrências
                    </button>
                    <button type="button" wire:click="setListMode('series')" class="{{ $segBtn }} {{ $listMode === 'series' ? $segOn : $segOff }}">
                        <x-nexus.glyph name="refresh" class="h-4 w-4" />
                        Séries
                    </button>
                </div>
            </div>
        @endif
        <label for="event-hide-past" class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100 dark:hover:bg-slate-900">
            <input id="event-hide-past" type="checkbox" wire:model.live="hidePast" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500 dark:border-slate-700" />
            <x-nexus.glyph name="eye-off" class="h-4 w-4 text-slate-500 dark:text-slate-400" />
            Ocultar o que já passou
        </label>
        <div class="w-full sm:w-64">
            <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Tipo</label>
            <div class="mt-1">
                <x-nexus.searchable-select
                    wire:model.live="typeFilter"
                    :options="collect([['value' => '0', 'label' => 'Todos']])->merge($eventTypes->map(fn ($t) => ['value' => (string) $t->id, 'label' => $t->name]))"
                    placeholder="Todos"
                    searchPlaceholder="Buscar tipo..."
                />
            </div>
        </div>
        @php
            $activeFilters = collect([$statusFilter !== '', $channelFilter !== ''])->filter()->count();
        @endphp
        <div x-data="{ open: @js($activeFilters > 0) }" class="contents">
        <button
            type="button"
            class="inline-flex min-h-11 w-full items-center justify-between rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-800 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100 sm:hidden"
            @click="open = !open"
            :aria-expanded="open"
            aria-controls="event-more-filters"
        >
            <span class="inline-flex items-center gap-2">
                <x-nexus.glyph name="filter" class="h-4 w-4 text-slate-500 dark:text-slate-400" />
                {{ $activeFilters > 0 ? 'Filtros ('.$activeFilters.')' : 'Filtros' }}
            </span>
            <svg class="h-4 w-4 transition" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 9l6 6 6-6" /></svg>
        </button>
        <div id="event-more-filters" @class(['flex flex-col gap-3 sm:contents', 'max-sm:hidden' => $activeFilters === 0]) :class="{ 'max-sm:hidden': !open }">
        <div>
            <label for="event-status-filter" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Situação</label>
            <x-nexus.searchable-select
                id="event-status-filter"
                wire:model.live="statusFilter"
                class="mt-1 min-w-[12rem]"
                placeholder="Todas"
                search-placeholder="Buscar situação..."
                :options="[
                    ['value' => '', 'label' => 'Todas'],
                    ['value' => 'draft', 'label' => 'Rascunho'],
                    ['value' => 'pending_approval', 'label' => 'Pendente'],
                    ['value' => 'published', 'label' => 'Publicado'],
                ]"
            />
        </div>
        <div>
            <label for="event-channel-filter" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Canal</label>
            <x-nexus.searchable-select
                id="event-channel-filter"
                wire:model.live="channelFilter"
                class="mt-1 min-w-[12rem]"
                placeholder="Todos"
                search-placeholder="Buscar canal..."
                :options="[
                    ['value' => '', 'label' => 'Todos'],
                    ['value' => 'bulletin', 'label' => 'Lista de batismos'],
                    ['value' => 'whatsapp', 'label' => 'WhatsApp'],
                    ['value' => 'bulletin_only', 'label' => 'Só boletim'],
                    ['value' => 'whatsapp_only', 'label' => 'Só WhatsApp'],
                ]"
            />
        </div>
        </div>
        </div>
    </div>

    @if ($result->truncated)
        <x-nexus.alert tone="warning">Primeiras 500 ocorrências. O período está incompleto.</x-nexus.alert>
    @endif

    @if ($pendingEvents !== [])
        <section aria-labelledby="pending-events-heading" data-tour="agenda-pending" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 dark:border-amber-900 dark:bg-amber-950/40">
            <h2 id="pending-events-heading" class="flex items-center gap-2 text-sm font-semibold text-amber-950 dark:text-amber-100">
                <x-nexus.glyph name="alert" class="h-4 w-4 shrink-0" />
                Para aprovar
            </h2>
            <p class="mt-1 text-sm text-amber-950 dark:text-amber-100">Listagem do que está pendente nesta vista. A aprovação continua na fila.</p>
            <ul class="mt-3 divide-y divide-amber-200 dark:divide-amber-900">
                @foreach ($pendingEvents as $pending)
                    <li class="flex flex-col gap-1 py-2 sm:flex-row sm:items-center sm:justify-between">
                        <span class="text-sm font-medium text-amber-950 dark:text-amber-100">{{ $pending['when'] }} · {{ $pending['title'] }}</span>
                        @if ($pending['canUpdate'])
                            <a href="{{ route('agenda.events.edit', $pending['editId']) }}" wire:navigate class="inline-flex min-h-11 items-center text-sm font-semibold text-amber-950 underline dark:text-amber-100">Abrir</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div wire:loading.class="opacity-50" data-tour="agenda-results" @class(['space-y-4', 'w-full min-w-0' => in_array($view, ['week', 'month', 'year'], true)])>
        @if ($listMode === 'series')
            @include('livewire.agenda.partials.event-series')
        @else
            @if ($showDisplayModes ?? false)
                @include('livewire.agenda.partials.event-display-modes')
            @endif
            @if ($view === 'week')
                @include('livewire.agenda.partials.event-week')
            @elseif ($view === 'agenda')
                @include('livewire.agenda.partials.event-agenda')
            @elseif ($showMonthGrid ?? false)
                @include('livewire.agenda.partials.event-month')
            @elseif ($showChartPartial ?? false)
                @include('livewire.agenda.partials.event-year')
            @else
                @include('livewire.agenda.partials.event-occurrences')
            @endif
        @endif
    </div>
</div>
