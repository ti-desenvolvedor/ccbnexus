@php
    $tz = \App\Services\BaptismListDocumentBlocks::DISPLAY_TIMEZONE;
    $field = 'mt-1 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-600 dark:bg-slate-950 dark:text-slate-100';
    $actionButton = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-900 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:hover:bg-slate-900';
    $compactLabel = 'sr-only sm:not-sr-only xl:sr-only 2xl:not-sr-only';
    $primaryButton = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-not-allowed disabled:opacity-50';
    $chip = 'inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border px-3.5 text-sm transition-colors focus-within:ring-2 focus-within:ring-primary-500 has-[:checked]:border-primary-700 has-[:checked]:bg-primary-700 has-[:checked]:font-semibold has-[:checked]:text-white border-slate-300 bg-white font-medium text-slate-600 hover:border-slate-400 dark:border-slate-600 dark:bg-slate-950 dark:text-slate-300';
    $statusBadge = fn ($rev) => match (true) {
        $rev->status === \App\Models\AgendaReport::STATUS_APPROVED => ['Aprovada', 'bg-emerald-50 text-emerald-800 ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-200 dark:ring-emerald-900'],
        $rev->rejected_at !== null => ['Reprovada', 'bg-rose-50 text-rose-800 ring-rose-200 dark:bg-rose-950/40 dark:text-rose-200 dark:ring-rose-900'],
        default => ['Rascunho', 'bg-amber-50 text-amber-800 ring-amber-200 dark:bg-amber-950/40 dark:text-amber-200 dark:ring-amber-900'],
    };
@endphp

<div class="min-w-0 space-y-6" data-tour="agenda-report-page">
    <header class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div class="min-w-0 max-w-[68ch] space-y-1" data-tour="agenda-report-context">
            <h1 class="text-balance text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">{{ __('Relatório da agenda') }}</h1>
            <p class="text-sm leading-6 text-slate-600 dark:text-slate-300">
                {{ __('Caderno anual em PDF: capa, índice, listagem geral, um calendário por mês e anotações.') }}
                {{ __('Contexto:') }}
                <span class="font-semibold text-slate-900 dark:text-slate-100">{{ $regional ? ($administration ? $administration->name.' · '.$regional->name : $regional->name) : __('nenhuma regional selecionada') }}</span>
            </p>
            <x-nexus.screen-tour id="agenda-report" />
        </div>
        <div role="tablist" aria-label="{{ __('Ano do relatório') }}" class="flex flex-wrap gap-2">
            @foreach ($years as $option)
                <button
                    type="button"
                    role="tab"
                    wire:click="setYear({{ $option }})"
                    aria-selected="{{ $year === $option ? 'true' : 'false' }}"
                    class="inline-flex min-h-11 min-w-[4.5rem] items-center justify-center rounded-xl px-3 text-sm font-semibold tabular-nums focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 {{ $year === $option ? 'bg-primary-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:hover:bg-slate-900' }}"
                >{{ $option }}</button>
            @endforeach
        </div>
    </header>

    @if (! $regional)
        <x-nexus.alert tone="warning">{{ __('Selecione uma regional no contexto do topo para gerar e revisar o relatório da agenda.') }}</x-nexus.alert>
    @endif

    @if (session('status'))
        <x-nexus.alert tone="success">{{ session('status') }}</x-nexus.alert>
    @endif

    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(24rem,42%)]">
        <div class="min-w-0 space-y-5">
            <section aria-labelledby="agenda-report-config" data-tour="agenda-report-config" class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-slate-800 dark:bg-slate-950">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 id="agenda-report-config" class="text-base font-semibold text-slate-900 dark:text-slate-50">{{ __('Configuração') }}</h2>
                        <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">{{ __('Vale para a próxima revisão. Cada revisão guarda a configuração e os eventos do momento em que foi gerada.') }}</p>
                    </div>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label for="agenda-report-title" class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
                        {{ __('Título da capa') }}
                        <input id="agenda-report-title" type="text" wire:model="settings.title" maxlength="{{ \App\Services\Agenda\AgendaReportSettings::TITLE_MAX }}" placeholder="Agenda" class="{{ $field }}" />
                    </label>
                    <label for="agenda-report-type" class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
                        {{ __('Tipo de evento') }}
                        <x-nexus.searchable-select
                            id="agenda-report-type"
                            wire:model="settings.event_type_id"
                            class="mt-1"
                            placeholder="{{ __('Todos os tipos') }}"
                            search-placeholder="{{ __('Buscar tipo...') }}"
                            :options="collect([['value' => '', 'label' => __('Todos os tipos')]])->concat($eventTypes->map(fn ($type) => ['value' => (string) $type->id, 'label' => $type->name]))"
                        />
                    </label>
                    <label for="agenda-report-status" class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
                        {{ __('Situação dos eventos') }}
                        <x-nexus.searchable-select
                            id="agenda-report-status"
                            wire:model="settings.status"
                            class="mt-1"
                            placeholder="{{ __('Todas') }}"
                            search-placeholder="{{ __('Buscar situação...') }}"
                            :options="collect([['value' => '', 'label' => __('Todas')]])->concat(collect($statusOptions)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values())"
                        />
                    </label>
                    <label for="agenda-report-channel" class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
                        {{ __('Canal') }}
                        <x-nexus.searchable-select
                            id="agenda-report-channel"
                            wire:model="settings.channel"
                            class="mt-1"
                            placeholder="{{ __('Todos') }}"
                            search-placeholder="{{ __('Buscar canal...') }}"
                            :options="collect([['value' => '', 'label' => __('Todos')]])->concat(collect($channelOptions)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values())"
                        />
                    </label>
                </div>

                <fieldset class="mt-5" data-tour="agenda-report-events">
                    <legend class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Eventos do caderno') }}</legend>
                    <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">
                        {{ $administration
                            ? __('Caderno da administração :name. Evento regional é o que não pertence a nenhuma administração.', ['name' => $administration->name])
                            : __('Evento regional é o que não pertence a nenhuma administração. Para o caderno de uma administração, troque o contexto no topo.') }}
                    </p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($scopeOptions as $scopeKey => $scopeLabel)
                            <label wire:key="agenda-scope-{{ $scopeKey }}" class="{{ $chip }}">
                                <input type="radio" wire:model.live="settings.scope" value="{{ $scopeKey }}" class="sr-only" />
                                {{ $scopeLabel }}
                            </label>
                        @endforeach
                        <label class="{{ $chip }}">
                            <input type="checkbox" wire:model="settings.mark_regional" class="sr-only" />
                            {{ __('Etiqueta «Regional» nos eventos regionais') }}
                        </label>
                    </div>

                    @if ($canGenerate)
                        <div
                            class="mt-3"
                            x-data="{
                                excluded: $wire.entangle('settings.excluded_events'),
                                search: '',
                                toggle(id) {
                                    this.excluded = this.excluded.includes(id) ? this.excluded.filter((x) => x !== id) : [...this.excluded, id];
                                },
                                visibleIds() {
                                    return [...this.$root.querySelectorAll('[data-event-id]')]
                                        .filter((el) => el.dataset.title.includes(this.search.trim().toLowerCase()))
                                        .map((el) => Number(el.dataset.eventId));
                                },
                                setVisible(included) {
                                    const ids = this.visibleIds();
                                    this.excluded = included
                                        ? this.excluded.filter((x) => ! ids.includes(x))
                                        : [...new Set([...this.excluded, ...ids])];
                                },
                            }"
                        >
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($pickingEvents)
                                    <button type="button" wire:click="closeEventPicker" class="{{ $actionButton }}">
                                        <x-nexus.glyph name="check" class="h-4 w-4 text-slate-500 dark:text-slate-400" />
                                        {{ __('Fechar a lista de eventos') }}
                                    </button>
                                @else
                                    <button type="button" wire:click="openEventPicker" wire:loading.attr="disabled" wire:target="openEventPicker" class="{{ $actionButton }}">
                                        <x-nexus.glyph name="spinner" class="h-4 w-4 animate-spin" wire:loading wire:target="openEventPicker" />
                                        {{ __('Escolher quais eventos entram') }}
                                    </button>
                                @endif
                                <p x-cloak x-show="excluded.length" class="text-sm text-slate-700 dark:text-slate-200">
                                    <span x-text="excluded.length === 1 ? '1 evento fora do caderno' : excluded.length + ' eventos fora do caderno'"></span>
                                    <button type="button" x-on:click="excluded = []" class="ml-1 min-h-11 font-semibold underline underline-offset-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">{{ __('Incluir todos de novo') }}</button>
                                </p>
                            </div>

                            @if ($pickingEvents)
                                <div class="mt-3 rounded-xl border border-slate-200 dark:border-slate-800">
                                    <div class="flex flex-col gap-2 border-b border-slate-100 p-3 sm:flex-row sm:items-center dark:border-slate-800">
                                        <label for="agenda-report-event-search" class="sr-only">{{ __('Buscar evento') }}</label>
                                        <input id="agenda-report-event-search" type="search" x-model="search" placeholder="{{ __('Buscar evento…') }}" class="{{ $field }} mt-0 sm:flex-1" />
                                        <div class="flex flex-wrap gap-1">
                                            <button type="button" wire:click="$refresh" title="{{ __('Refaz a lista com os filtros atuais') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-slate-700 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-200 dark:hover:bg-slate-800">{{ __('Atualizar') }}</button>
                                            <button type="button" x-on:click="setVisible(true)" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-slate-700 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-200 dark:hover:bg-slate-800">{{ __('Marcar todos') }}</button>
                                            <button type="button" x-on:click="setVisible(false)" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-slate-700 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-200 dark:hover:bg-slate-800">{{ __('Desmarcar todos') }}</button>
                                        </div>
                                    </div>
                                    @if ($candidates === [])
                                        <p class="p-4 text-sm text-slate-600 dark:text-slate-300">{{ __('Nenhum evento em :year com os filtros acima.', ['year' => $year]) }}</p>
                                    @else
                                        <p class="px-3 pt-2 text-xs text-slate-500 dark:text-slate-400">{{ __('Desmarque o que não deve sair no caderno. Evento que se repete sai ou entra com todas as datas.') }}</p>
                                        <ul class="max-h-96 divide-y divide-slate-100 overflow-y-auto dark:divide-slate-800">
                                            @foreach ($candidates as $item)
                                                <li
                                                    wire:key="agenda-candidate-{{ $item['id'] }}"
                                                    data-event-id="{{ $item['id'] }}"
                                                    data-title="{{ mb_strtolower($item['title']) }}"
                                                    x-show="$el.dataset.title.includes(search.trim().toLowerCase())"
                                                >
                                                    <label class="flex min-h-11 cursor-pointer items-center gap-3 px-3 py-2 hover:bg-slate-50 dark:hover:bg-slate-900">
                                                        <input
                                                            type="checkbox"
                                                            x-bind:checked="! excluded.includes({{ $item['id'] }})"
                                                            x-on:change="toggle({{ $item['id'] }})"
                                                            class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                                                        />
                                                        <span class="min-w-0 flex-1">
                                                            <span class="block text-sm font-medium text-slate-900 dark:text-slate-100">{{ $item['title'] }}</span>
                                                            <span class="block text-xs text-slate-500 dark:text-slate-400">
                                                                {{ \Illuminate\Support\Carbon::parse($item['first'])->format('d/m') }}
                                                                @if ($item['count'] > 1)
                                                                    · {{ __(':count datas no ano', ['count' => $item['count']]) }}
                                                                @endif
                                                            </span>
                                                        </span>
                                                        @if ($item['regional'])
                                                            <span class="shrink-0 rounded-full bg-primary-50 px-2 py-0.5 text-xs font-semibold text-primary-800 ring-1 ring-inset ring-primary-200 dark:bg-primary-900/30 dark:text-primary-100 dark:ring-primary-800">{{ __('Regional') }}</span>
                                                        @endif
                                                    </label>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif
                </fieldset>

                <fieldset class="mt-5">
                    <legend class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Páginas do caderno') }}</legend>
                    <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">{{ __('Os meses sempre entram. O índice se ajusta às páginas escolhidas.') }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($pageOptions as $key => $label)
                            <label wire:key="agenda-page-{{ $key }}" class="{{ $chip }}">
                                <input type="checkbox" wire:model="settings.pages.{{ $key }}" class="sr-only" />
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset class="mt-5">
                    <legend class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Calendário de cada mês') }}</legend>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <label class="{{ $chip }}">
                            <input type="checkbox" wire:model="settings.holidays" class="sr-only" />
                            {{ __('Marcar feriados, Enem e eleições') }}
                        </label>
                        <label class="{{ $chip }}">
                            <input type="checkbox" wire:model="settings.legend" class="sr-only" />
                            {{ __('Legenda abaixo do calendário') }}
                        </label>
                    </div>
                </fieldset>

                <fieldset class="mt-5">
                    <legend class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Cores dos eventos') }}</legend>
                    <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">{{ __('A cor de cada evento se escolhe no cadastro do evento, aba Avisos. Aqui fica o texto que aparece na legenda.') }}</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        @foreach (\App\Services\Agenda\AgendaReportColors::COLORS as $colorKey => $color)
                            <label wire:key="agenda-color-{{ $colorKey }}" for="agenda-report-color-{{ $colorKey }}" class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
                                <span class="inline-flex items-center gap-2">
                                    <span aria-hidden="true" class="inline-block h-3.5 w-3.5 rounded-full" style="background: {{ $color['fill'] }}"></span>
                                    {{ $color['label'] }}
                                </span>
                                <input id="agenda-report-color-{{ $colorKey }}" type="text" wire:model="settings.color_labels.{{ $colorKey }}" maxlength="{{ \App\Services\Agenda\AgendaReportSettings::LEGEND_MAX }}" placeholder="{{ \App\Services\Agenda\AgendaReportColors::defaultLegend($colorKey) }}" class="{{ $field }}" />
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                @error('year')
                    <div class="mt-4"><x-nexus.inline-message>{{ $message }}</x-nexus.inline-message></div>
                @enderror

                <div data-tour="agenda-report-generate" class="mt-5 flex flex-col gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:flex-wrap sm:items-center dark:border-slate-800">
                    @if ($canUpdate)
                        <button type="button" wire:click="refreshDraft" wire:loading.attr="disabled" wire:target="refreshDraft" class="{{ $primaryButton }}">
                            <x-nexus.glyph name="refresh" class="h-4 w-4" wire:loading.remove wire:target="refreshDraft" />
                            <x-nexus.glyph name="spinner" class="h-4 w-4 animate-spin" wire:loading wire:target="refreshDraft" />
                            <span wire:loading.remove wire:target="refreshDraft">{{ __('Atualizar :rev', ['rev' => $report->label()]) }}</span>
                            <span wire:loading wire:target="refreshDraft">{{ __('Atualizando o caderno…') }}</span>
                        </button>
                    @endif
                    <button type="button" wire:click="generate" wire:loading.attr="disabled" wire:target="generate" @disabled(! $canGenerate) class="{{ $canUpdate ? $actionButton : $primaryButton }}">
                        <x-nexus.glyph name="refresh" class="h-4 w-4" wire:loading.remove wire:target="generate" />
                        <x-nexus.glyph name="spinner" class="h-4 w-4 animate-spin" wire:loading wire:target="generate" />
                        <span wire:loading.remove wire:target="generate">{{ $canUpdate || $revisions->isNotEmpty() ? __('Nova revisão de :year', ['year' => $year]) : __('Gerar revisão de :year', ['year' => $year]) }}</span>
                        <span wire:loading wire:target="generate">{{ __('Gerando o caderno…') }}</span>
                    </button>
                    @if ($canGenerate)
                        <button type="button" wire:click="saveDefault" wire:loading.attr="disabled" wire:target="saveDefault" class="{{ $actionButton }}">
                            <x-nexus.glyph name="check" class="h-4 w-4 text-slate-500 dark:text-slate-400" />
                            {{ $administration ? __('Salvar como padrão da administração') : __('Salvar como padrão da regional') }}
                        </button>
                        <button type="button" wire:click="restoreDefault" class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl px-3 text-sm font-semibold text-slate-700 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-200 dark:hover:bg-slate-800">
                            <x-nexus.glyph name="undo" class="h-4 w-4 text-slate-500 dark:text-slate-400" />
                            {{ __('Voltar ao padrão') }}
                        </button>
                    @elseif ($regional)
                        <p class="text-sm text-slate-600 dark:text-slate-300">{{ __('Você pode ver e conferir. Gerar revisões é da secretaria.') }}</p>
                    @endif
                </div>
            </section>

            <section aria-labelledby="agenda-report-revisions" data-tour="agenda-report-revisions" class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950">
                <div class="flex items-center justify-between gap-2 px-4 pb-2 pt-4 sm:px-5">
                    <h2 id="agenda-report-revisions" class="text-base font-semibold text-slate-900 dark:text-slate-50">{{ __('Revisões de :year', ['year' => $year]) }}</h2>
                    @if ($approvedRevision)
                        <span class="text-sm text-slate-600 dark:text-slate-300">{{ __('Aprovada vigente: :rev', ['rev' => $approvedRevision->label()]) }}</span>
                    @endif
                </div>
                @if ($revisions->isEmpty())
                    <x-nexus.empty-state
                        :title="__('Nenhuma revisão de :year', ['year' => $year])"
                        :description="$canGenerate ? __('Ajuste a configuração e gere a primeira revisão. Ela aparece aqui e na folha ao lado.') : __('Quando a secretaria gerar o caderno deste ano, ele aparece aqui.')"
                    />
                @else
                    <ul class="divide-y divide-slate-100 border-t border-slate-100 dark:divide-slate-800 dark:border-slate-800">
                        @foreach ($revisions as $rev)
                            @php
                                [$badgeLabel, $badgeClass] = $statusBadge($rev);
                                $deleteTarget = [
                                    'id' => $rev->id,
                                    'label' => $rev->label().' · '.$year,
                                    'approved' => $rev->isApproved(),
                                ];
                            @endphp
                            <li wire:key="agenda-rev-{{ $rev->id }}" class="flex flex-col sm:flex-row sm:items-center {{ $report?->id === $rev->id ? 'bg-primary-50 dark:bg-primary-900/20' : '' }}">
                                <button
                                    type="button"
                                    wire:click="selectRevision({{ $rev->id }})"
                                    aria-current="{{ $report?->id === $rev->id ? 'true' : 'false' }}"
                                    class="flex min-h-11 min-w-0 flex-1 items-center gap-3 px-4 py-3 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 sm:px-5 {{ $report?->id === $rev->id ? '' : 'hover:bg-slate-50 dark:hover:bg-slate-900' }}"
                                >
                                    <span class="w-10 shrink-0 text-sm font-semibold tabular-nums text-slate-900 dark:text-slate-100">{{ $rev->label() }}</span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm text-slate-800 dark:text-slate-100">
                                            {{ $rev->created_at->timezone($tz)->format('d/m/Y H:i') }}
                                            @if ($rev->creator)
                                                · {{ $rev->creator->name }}
                                            @endif
                                        </span>
                                        <span class="block text-xs text-slate-500 dark:text-slate-400">
                                            {{ trans_choice('{0} nenhum evento|{1} 1 evento|[2,*] :count eventos', $rev->event_count, ['count' => $rev->event_count]) }}
                                            · {{ trans_choice('{0} sem conferência|{1} 1 conferência|[2,*] :count conferências', $rev->checks_count, ['count' => $rev->checks_count]) }}
                                        </span>
                                    </span>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $badgeClass }}">{{ $badgeLabel }}</span>
                                </button>
                                @if ($canDeleteRevisions)
                                    <button
                                        type="button"
                                        x-data
                                        x-on:click="$dispatch('agenda-report-delete-target', @js($deleteTarget)); $dispatch('open-modal', 'agenda-report-delete')"
                                        aria-label="{{ __('Excluir a revisão :rev de :year', ['rev' => $rev->label(), 'year' => $year]) }}"
                                        class="mx-4 mb-3 inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl border border-rose-200 px-4 text-sm font-semibold text-rose-800 hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 sm:mb-0 sm:ml-0 dark:border-rose-900 dark:text-rose-200"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4h6v3"/></svg>
                                        {{ __('Excluir') }}
                                    </button>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @if ($canDeleteRevisions && $deletedRevisions->isNotEmpty())
                <section aria-labelledby="agenda-report-deleted" data-tour="agenda-report-deleted" class="rounded-xl border border-dashed border-slate-300 bg-white dark:border-slate-700 dark:bg-slate-950">
                    <div class="border-b border-slate-200 px-4 py-3 sm:px-5 dark:border-slate-800">
                        <h2 id="agenda-report-deleted" class="text-base font-semibold text-slate-900 dark:text-slate-50">{{ __('Revisões excluídas de :year', ['year' => $year]) }}</h2>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('Só quem pode excluir revisões vê esta área. Restaurar devolve a revisão como estava.') }}</p>
                    </div>
                    <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($deletedRevisions as $deleted)
                            @php($deletedLabel = $deleted->label().' · '.$year)
                            <li wire:key="agenda-deleted-{{ $deleted->id }}" class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $deletedLabel }}</p>
                                    <p class="text-sm text-slate-600 dark:text-slate-300">
                                        {{ __('Excluída') }}{{ $deleted->deleter ? ' '.__('por').' '.$deleted->deleter->name : '' }} · {{ $deleted->deleted_at->timezone($tz)->format('d/m/Y H:i') }}
                                    </p>
                                    @if ($deleted->deletion_reason)
                                        <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">{{ __('Motivo:') }} {{ $deleted->deletion_reason }}</p>
                                    @endif
                                </div>
                                <button
                                    type="button"
                                    x-data
                                    x-on:click="$dispatch('agenda-report-restore-target', @js(['id' => $deleted->id, 'label' => $deletedLabel])); $dispatch('open-modal', 'agenda-report-restore')"
                                    class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-800 dark:text-primary-300"
                                >{{ __('Restaurar') }}</button>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        <aside aria-label="{{ __('Folha e aprovação') }}" data-tour="agenda-report-sheet" class="min-w-0 xl:sticky xl:top-20">
            @if ($report)
                @php([$badgeLabel, $badgeClass] = $statusBadge($report))
                <div class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950">
                    <div class="space-y-3 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-base font-semibold text-slate-900 dark:text-slate-50">
                                {{ $report->label() }} · {{ $year }}
                                <span class="ml-1 rounded-full px-2 py-0.5 align-middle text-xs font-semibold ring-1 ring-inset {{ $badgeClass }}">{{ $badgeLabel }}</span>
                            </p>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('secretaria.agenda-report.pdf', $report) }}" title="{{ __('Baixar PDF') }}" class="{{ $actionButton }}">
                                    <x-nexus.glyph name="download" class="h-4 w-4 text-slate-500 dark:text-slate-400" />
                                    <span class="{{ $compactLabel }}">{{ __('Baixar PDF') }}</span>
                                </a>
                                @if ($canShare)
                                    @include('livewire.secretaria.partials.agenda-report-share')
                                @endif
                            </div>
                        </div>

                        @if ($settingsDiffer && $canGenerate)
                            <p class="flex flex-wrap items-center gap-x-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:bg-amber-950/40 dark:text-amber-100">
                                {{ $canUpdate
                                    ? __('A configuração ao lado é diferente desta revisão. Atualize a revisão em rascunho para aplicar, sem criar outra.')
                                    : __('A configuração ao lado é diferente desta revisão. Gere uma revisão nova para aplicar.') }}
                                <button type="button" wire:click="useRevisionSettings" class="min-h-11 font-semibold underline underline-offset-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">{{ __('Usar a configuração da :rev', ['rev' => $report->label()]) }}</button>
                            </p>
                        @endif

                        @if ($report->isApproved())
                            <p data-tour="agenda-report-review" class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-100">
                                {{ __('Aprovada em :at por :name. Esta revisão não muda mais; para corrigir, gere uma revisão nova.', [
                                    'at' => $report->approved_at?->timezone($tz)->format('d/m/Y H:i'),
                                    'name' => $report->approver?->name ?? '—',
                                ]) }}
                            </p>
                        @else
                            @if ($report->rejected_at)
                                <div class="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-900 dark:bg-rose-950/40 dark:text-rose-100">
                                    <p class="font-semibold">{{ __('Reprovada em :at por :name', ['at' => $report->rejected_at->timezone($tz)->format('d/m/Y H:i'), 'name' => $report->rejecter?->name ?? '—']) }}</p>
                                    <p class="mt-0.5">{{ $report->rejection_reason }}</p>
                                </div>
                            @endif

                            <div data-tour="agenda-report-review" class="space-y-3 rounded-lg border border-slate-100 p-3 dark:border-slate-800" x-data="{ rejecting: false }" x-on:agenda-report-rejected.window="rejecting = false">
                                <p class="text-sm text-slate-700 dark:text-slate-200">
                                    @if ($report->checks->isEmpty())
                                        {{ __('Ninguém conferiu ainda. Aprovar exige pelo menos uma conferência.') }}
                                    @else
                                        {{ __('Conferido por :names.', ['names' => $report->checks->map(fn ($check) => $check->user?->name)->filter()->join(', ', ' e ')]) }}
                                    @endif
                                </p>
                                <div class="flex flex-wrap gap-2">
                                    @if ($canCheck)
                                        <button type="button" wire:click="toggleCheck" wire:loading.attr="disabled" wire:target="toggleCheck" aria-pressed="{{ $checkedByMe ? 'true' : 'false' }}" class="{{ $actionButton }}">
                                            <x-nexus.glyph name="check" class="h-4 w-4 {{ $checkedByMe ? 'text-emerald-600' : 'text-slate-500 dark:text-slate-400' }}" />
                                            {{ $checkedByMe ? __('Retirar minha conferência') : __('Marcar como conferido') }}
                                        </button>
                                    @endif
                                    @if ($canApprove)
                                        <button
                                            type="button"
                                            wire:click="approve"
                                            wire:confirm="{{ __('Aprovar a :rev de :year? Depois de aprovada a revisão não muda mais.', ['rev' => $report->label(), 'year' => $year]) }}"
                                            wire:loading.attr="disabled"
                                            wire:target="approve"
                                            @disabled($report->checks->isEmpty())
                                            class="{{ $primaryButton }}"
                                        >
                                            <x-nexus.glyph name="seal" class="h-4 w-4" />
                                            {{ __('Aprovar') }}
                                        </button>
                                        <button type="button" x-on:click="rejecting = !rejecting" :aria-expanded="rejecting" aria-controls="agenda-report-reject" class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl px-3 text-sm font-semibold text-rose-700 hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-rose-300 dark:hover:bg-rose-950/40">
                                            <x-nexus.glyph name="reject" class="h-4 w-4" />
                                            {{ __('Reprovar') }}
                                        </button>
                                    @endif
                                </div>
                                @error('review')
                                    <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message>
                                @enderror
                                @if ($canApprove)
                                    <form id="agenda-report-reject" x-cloak x-show="rejecting" wire:submit="reject" class="space-y-2">
                                        <label for="agenda-report-reject-reason" class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
                                            {{ __('O que precisa ser ajustado') }}
                                            <textarea id="agenda-report-reject-reason" wire:model="rejectionReason" rows="3" maxlength="500" class="{{ $field }}"></textarea>
                                        </label>
                                        @error('rejectionReason')
                                            <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message>
                                        @enderror
                                        <button type="submit" wire:loading.attr="disabled" wire:target="reject" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-rose-700 px-4 text-sm font-semibold text-white hover:bg-rose-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50">
                                            {{ __('Reprovar revisão') }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="border-t border-slate-200 dark:border-slate-800">
                        <div class="flex items-center justify-between gap-2 px-4 py-2">
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Folha') }}</p>
                            <a href="{{ route('secretaria.agenda-report.preview', $report) }}" target="_blank" rel="noopener" title="{{ __('Abrir em tela cheia') }}" class="inline-flex min-h-11 min-w-11 items-center justify-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-slate-700 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-200 dark:hover:bg-slate-800">
                                <x-nexus.glyph name="external" class="h-4 w-4 text-slate-500 dark:text-slate-400" />
                                <span class="{{ $compactLabel }}">{{ __('Abrir em tela cheia') }}</span>
                            </a>
                        </div>
                        <iframe
                            wire:key="agenda-report-frame-{{ $report->id }}"
                            src="{{ route('secretaria.agenda-report.preview', $report) }}"
                            title="{{ __('Prévia do relatório da agenda :rev', ['rev' => $report->label()]) }}"
                            loading="lazy"
                            class="block h-[75vh] w-full rounded-b-xl bg-stone-200"
                        ></iframe>
                    </div>
                </div>
            @else
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-6 dark:border-slate-700 dark:bg-slate-950">
                    <x-nexus.empty-state
                        :title="__('A folha aparece aqui')"
                        :description="__('Gere ou escolha uma revisão para ver o caderno exatamente como sai no PDF, aprovar e compartilhar.')"
                    />
                </div>
            @endif
        </aside>
    </div>

    @if ($canDeleteRevisions)
        @include('livewire.secretaria.partials.agenda-report-delete-modal')
    @endif
</div>
