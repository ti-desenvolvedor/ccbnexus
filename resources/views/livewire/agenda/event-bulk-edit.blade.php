@php
    use App\Services\Agenda\EventBulkEdit as BulkEdit;

    $tz = config('app.timezone');
    $selectedCount = count($selected);
    $selectedIds = array_map('intval', $selected);
    $tabBtn = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg px-4 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500';
    $tabOn = 'bg-primary-600 text-white shadow-sm';
    $tabOff = 'text-slate-600 hover:bg-white/60 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/60 dark:hover:text-slate-100';
    $ghostBtn = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:hover:bg-slate-900';
    $panel = 'space-y-4 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950';
    $modes = [
        BulkEdit::MODE_AUDIENCE => ['label' => 'Público na lista', 'icon' => 'document'],
        BulkEdit::MODE_STRUCTURE => ['label' => 'Estrutura', 'icon' => 'layers'],
        BulkEdit::MODE_NOTICES => ['label' => 'Avisos', 'icon' => 'chat'],
    ];
    $summary = function ($event) use ($mode, $colors) {
        if ($mode === BulkEdit::MODE_STRUCTURE) {
            $parts = collect(BulkEdit::STRUCTURE_FLAGS)->filter(fn ($label, $field) => $event->{$field})->values();
            if ($event->needs_meals) {
                $meals = collect(BulkEdit::MEAL_FLAGS)->filter(fn ($label, $field) => $event->{$field})->values();
                if ($meals->isNotEmpty()) {
                    $parts = $parts->map(fn ($label) => $label === 'Refeições' ? 'Refeições ('.$meals->implode(', ').')' : $label);
                }
            }
            if ($event->expected_attendees !== null) {
                $parts->prepend($event->expected_attendees.' participantes previstos');
            }

            return $parts->isEmpty() ? null : $parts->implode(' · ');
        }

        return collect([
            $event->include_on_baptism_list ? 'Na lista de batismos' : 'Fora da lista de batismos',
            $event->whatsapp_enabled ? 'WhatsApp ligado'.($event->whatsappNoticeTemplate ? ' ('.$event->whatsappNoticeTemplate->name.')' : '') : 'WhatsApp desligado',
            $event->whatsapp_groups_count ? trans_choice('{1} 1 grupo|[2,*] :count grupos', $event->whatsapp_groups_count, ['count' => $event->whatsapp_groups_count]) : null,
            'Cor '.($event->report_color ? mb_strtolower($colors[$event->report_color]['label'] ?? $event->report_color) : 'padrão'),
        ])->filter()->implode(' · ');
    };
@endphp

<div class="space-y-6" data-tour="bulk-edit-page" data-tour-mode="{{ $mode }}">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-50">{{ __('Editar eventos em lote') }}</h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-600 dark:text-slate-300">{{ __('Escolha o que mudar, marque os eventos da regional ativa e aplique. Só muda o que você escolher; o resto de cada evento fica como está. Uma série leva a mudança para todas as suas datas.') }}</p>
            <x-nexus.screen-tour id="event-bulk-edit" />
        </div>
        <a href="{{ \App\Support\AgendaListReturn::url() }}" wire:navigate class="{{ $ghostBtn }}">
            <x-nexus.glyph name="chevron-left" class="h-4 w-4" />
            {{ __('Voltar à agenda') }}
        </a>
    </header>

    @if (! $regionalId)
        <x-nexus.alert tone="warning">{{ __('Selecione uma regional no topo para buscar eventos.') }}</x-nexus.alert>
    @endif

    @if ($notice !== '')
        <x-nexus.alert tone="success">{{ $notice }}</x-nexus.alert>
    @endif

    <div role="tablist" aria-label="{{ __('O que mudar') }}" data-tour="bulk-edit-modes" class="grid grid-cols-3 gap-1 rounded-xl border border-slate-200 bg-slate-100 p-1 sm:inline-grid dark:border-slate-800 dark:bg-slate-900">
        @foreach ($modes as $key => $item)
            <button type="button" role="tab" wire:click="setMode('{{ $key }}')" aria-selected="{{ $mode === $key ? 'true' : 'false' }}" class="{{ $tabBtn }} {{ $mode === $key ? $tabOn : $tabOff }}">
                <x-nexus.glyph :name="$item['icon']" class="h-4 w-4" />
                {{ __($item['label']) }}
            </button>
        @endforeach
    </div>

    <section data-tour="bulk-edit-filters" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr)_minmax(0,1.2fr)_minmax(0,1fr)_minmax(0,1fr)] lg:items-end dark:border-slate-800 dark:bg-slate-950">
        <label class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
            {{ __('Título ou local') }}
            <input type="search" wire:model.live.debounce.400ms="search" placeholder="{{ __('Ex.: RLM, Jardim Santo Eduardo') }}" class="mt-1 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-base dark:border-slate-600 dark:bg-slate-950" />
        </label>
        <div class="text-sm font-semibold text-slate-800 dark:text-slate-100">
            {{ __('Tipo') }}
            @php $allTypes = $mode === BulkEdit::MODE_AUDIENCE ? __('RCO, RMA, RLA e RLM') : __('Todos os tipos'); @endphp
            <div class="mt-1" wire:key="type-filter-{{ $mode }}">
                <x-nexus.searchable-select
                    wire:model.live="typeFilter"
                    placeholder="{{ $allTypes }}"
                    search-placeholder="{{ __('Buscar tipo...') }}"
                    :options="[['value' => '', 'label' => $allTypes], ...$eventTypes->map(fn ($type) => ['value' => (string) $type->id, 'label' => $type->name])->all()]"
                />
            </div>
        </div>
        <label class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
            {{ __('De') }}
            <input type="date" wire:model.live="dateFrom" class="mt-1 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm tabular-nums dark:border-slate-600 dark:bg-slate-950" />
        </label>
        <label class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
            {{ __('Até') }}
            <input type="date" wire:model.live="dateTo" class="mt-1 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm tabular-nums dark:border-slate-600 dark:bg-slate-950" />
        </label>
    </section>

    @if ($regionalId)
        <form wire:submit="apply" class="space-y-4">
            @if ($mode === BulkEdit::MODE_AUDIENCE)
                <section data-tour="bulk-edit-fields" class="{{ $panel }}">
                    <p id="bulk-audience-label" class="mb-1 block text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Público na lista de batismos') }}</p>
                    <div wire:key="bulk-audience-editor">
                        <x-ui.simple-editor
                            model="audienceText"
                            :value="$audienceText"
                            :placeholder="__('Escreva o texto, ou use “Usar este texto” num evento da lista. Vazio volta cada evento ao texto padrão do tipo.')"
                            labelledby="bulk-audience-label"
                            body-class="min-h-20"
                        />
                    </div>
                    @error('audienceText') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                </section>
            @elseif ($mode === BulkEdit::MODE_STRUCTURE)
                <section data-tour="bulk-edit-fields" class="{{ $panel }}">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('O evento vai precisar de…') }}</h2>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('"Manter" deixa cada evento como está. Sem refeições, os itens de refeição saem; sem outros materiais, a especificação sai.') }}</p>
                    </div>
                    <div class="grid gap-3 lg:grid-cols-2">
                        @foreach (BulkEdit::STRUCTURE_FLAGS as $field => $label)
                            @include('livewire.agenda.partials.bulk-edit-flag', ['field' => $field, 'label' => __($label)])
                        @endforeach
                    </div>
                    <div class="border-t border-slate-200 pt-4 dark:border-slate-800">
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Refeições previstas') }}</h3>
                        <div class="mt-3 grid gap-3 lg:grid-cols-2">
                            @foreach (BulkEdit::MEAL_FLAGS as $field => $label)
                                @include('livewire.agenda.partials.bulk-edit-flag', ['field' => $field, 'label' => __($label)])
                            @endforeach
                        </div>
                    </div>
                    <div class="grid gap-4 border-t border-slate-200 pt-4 md:grid-cols-2 dark:border-slate-800">
                        <div>
                            <label for="bulk-expected" class="block text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Previsão de participantes') }}</label>
                            <input id="bulk-expected" type="number" min="0" step="1" wire:model="expectedAttendees" @disabled($clearExpectedAttendees) placeholder="{{ __('Vazio = manter') }}" class="mt-1 block min-h-11 w-full max-w-xs rounded-xl border border-slate-300 px-3 text-base tabular-nums disabled:opacity-50 dark:border-slate-700 dark:bg-slate-950" />
                            <label class="mt-1 flex min-h-11 items-center gap-2 text-sm text-slate-700 dark:text-slate-200">
                                <input type="checkbox" wire:model.live="clearExpectedAttendees" class="rounded" />
                                {{ __('Apagar a previsão') }}
                            </label>
                        </div>
                        <div>
                            <label for="bulk-other-note" class="block text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Especificação dos outros materiais') }}</label>
                            <textarea id="bulk-other-note" wire:model="otherMaterialsNote" rows="2" maxlength="2000" placeholder="{{ __('Vazio = manter. Ex.: escadas, cordas, maca…') }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"></textarea>
                        </div>
                    </div>
                </section>
            @else
                <section data-tour="bulk-edit-fields" class="{{ $panel }}">
                    <div class="grid gap-3 lg:grid-cols-2">
                        @foreach (BulkEdit::NOTICE_FLAGS as $field => $label)
                            @include('livewire.agenda.partials.bulk-edit-flag', ['field' => $field, 'label' => __($label)])
                        @endforeach
                    </div>
                    <div class="grid gap-4 border-t border-slate-200 pt-4 md:grid-cols-2 dark:border-slate-800">
                        <div>
                            <label for="bulk-template" class="block text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Modelo do WhatsApp') }}</label>
                            <x-nexus.searchable-select
                                id="bulk-template"
                                wire:model="template"
                                class="mt-1"
                                search-placeholder="{{ __('Buscar modelo...') }}"
                                :options="[['value' => 'keep', 'label' => __('Manter o de cada evento')], ...$templates->map(fn ($tpl) => ['value' => (string) $tpl->id, 'label' => $tpl->name])->all()]"
                            />
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('Ao ligar o aviso, cada evento precisa de um modelo. Com o aviso desligado, o modelo sai.') }}</p>
                        </div>
                        <div>
                            <label for="bulk-color" class="block text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Cor no relatório da agenda') }}</label>
                            <x-nexus.searchable-select
                                id="bulk-color"
                                wire:model="reportColor"
                                class="mt-1"
                                search-placeholder="{{ __('Buscar cor...') }}"
                                :options="[['value' => 'keep', 'label' => __('Manter a de cada evento')], ['value' => '', 'label' => __('Padrão (verde)')], ...collect($colors)->map(fn ($color, $key) => ['value' => $key, 'label' => $color['label']])->values()->all()]"
                            />
                        </div>
                    </div>
                    <fieldset class="border-t border-slate-200 pt-4 dark:border-slate-800">
                        <legend class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Grupos do aviso') }}</legend>
                        <div class="mt-2 flex flex-col gap-1 sm:flex-row sm:gap-4">
                            <label class="flex min-h-11 items-center gap-2 text-sm">
                                <input type="radio" wire:model.live="groupsMode" value="keep" />
                                {{ __('Manter os grupos de cada evento') }}
                            </label>
                            <label class="flex min-h-11 items-center gap-2 text-sm">
                                <input type="radio" wire:model.live="groupsMode" value="replace" />
                                {{ __('Trocar pelos grupos marcados') }}
                            </label>
                        </div>
                        @if ($groupsMode === 'replace')
                            @if ($groups->isEmpty())
                                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ __('Esta regional não tem grupos ativos. Trocar deixa os eventos sem grupo.') }}</p>
                            @else
                                <div class="mt-2 grid gap-1 sm:grid-cols-2">
                                    @foreach ($groups as $group)
                                        <label class="flex min-h-11 items-center gap-2 text-sm">
                                            <input type="checkbox" wire:model="groupIds" value="{{ $group->id }}" class="rounded" />
                                            {{ $group->name }}
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    </fieldset>
                </section>
            @endif

            @error('changes') <x-nexus.alert tone="danger">{{ $message }}</x-nexus.alert> @enderror

            <div data-tour="bulk-edit-apply" class="sticky top-2 z-10 flex flex-col gap-2 rounded-2xl border border-slate-200 bg-white/95 p-3 shadow-sm backdrop-blur sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-950/95">
                <p class="text-sm text-slate-700 dark:text-slate-200" aria-live="polite">
                    <span class="font-semibold tabular-nums">{{ $selectedCount }}</span>
                    {{ $selectedCount === 1 ? __('evento selecionado') : __('eventos selecionados') }}
                </p>
                <div class="flex flex-col gap-2 sm:flex-row">
                    @if ($results->isNotEmpty())
                        <button type="button" wire:click="selectIds(@js($results->pluck('id')->all()))" class="{{ $ghostBtn }}">{{ __('Selecionar todos (:count)', ['count' => $results->count()]) }}</button>
                    @endif
                    @if ($selectedCount > 0)
                        <button type="button" wire:click="clearSelection" class="{{ $ghostBtn }}">{{ __('Limpar seleção') }}</button>
                    @endif
                    <button
                        type="submit"
                        @disabled($selectedCount === 0)
                        wire:loading.attr="disabled"
                        wire:target="apply"
                        wire:confirm="{{ trans_choice('{1} Aplicar a mudança em 1 evento?|[2,*] Aplicar a mudança em :count eventos?', max(1, $selectedCount), ['count' => $selectedCount]) }}"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <x-nexus.glyph name="check" class="h-4 w-4" />
                        <span wire:loading.remove wire:target="apply">{{ __('Aplicar aos selecionados') }}</span>
                        <span wire:loading wire:target="apply">{{ __('Aplicando…') }}</span>
                    </button>
                </div>
            </div>
            @error('selected') <x-nexus.alert tone="danger">{{ $message }}</x-nexus.alert> @enderror
        </form>

        @if ($results->isEmpty())
            <div data-tour="bulk-edit-empty">
            <x-nexus.empty-state
                title="{{ __('Nenhum evento encontrado') }}"
                description="{{ $mode === BulkEdit::MODE_AUDIENCE
                    ? __('Ajuste o texto, o tipo ou o período. Só aparecem RCO, RMA, RLA e RLM que você pode editar; a série aparece uma vez, na primeira data.')
                    : __('Ajuste o texto, o tipo ou o período. Só aparecem eventos que você pode editar; a série aparece uma vez, na primeira data.') }}"
            />
            </div>
        @else
            @if ($results->count() >= $maxResults)
                <x-nexus.alert tone="info">{{ __('Mostrando os primeiros :max eventos. Refine a busca para ver os outros.', ['max' => $maxResults]) }}</x-nexus.alert>
            @endif
            <ul class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white dark:divide-slate-800 dark:border-slate-800 dark:bg-slate-950">
                @foreach ($results as $event)
                    @php
                        $checked = in_array($event->id, $selectedIds, true);
                        $own = $mode === BulkEdit::MODE_AUDIENCE ? \App\Services\EventService::bulletinAudience($event) : null;
                        $line = $mode === BulkEdit::MODE_AUDIENCE ? $own : $summary($event);
                    @endphp
                    <li wire:key="bulk-edit-row-{{ $mode }}-{{ $event->id }}" @class(['flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-start sm:gap-3', 'bg-primary-50 dark:bg-primary-900/20' => $checked])>
                        <div class="flex min-w-0 flex-1 items-start gap-3">
                            <input
                                id="bulk-edit-event-{{ $event->id }}"
                                type="checkbox"
                                wire:model.live="selected"
                                value="{{ $event->id }}"
                                class="mt-1 h-5 w-5 shrink-0 rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                            />
                            <label for="bulk-edit-event-{{ $event->id }}" class="min-w-0 flex-1 cursor-pointer">
                                <span class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-sm font-semibold tabular-nums text-slate-900 dark:text-slate-100">{{ $event->starts_at?->timezone($tz)->format('d/m/Y H:i') }}</span>
                                    <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $event->eventType?->name ?? __('Sem tipo') }}</span>
                                    @if ($event->occurrences_count)
                                        <span class="inline-flex rounded-full bg-primary-50 px-2 py-0.5 text-xs font-semibold text-primary-700 dark:bg-primary-900/30 dark:text-primary-200">{{ __('Série') }} · {{ $event->occurrences_count + 1 }} {{ __('datas') }}</span>
                                    @endif
                                </span>
                                <span class="mt-0.5 block truncate text-sm text-slate-800 dark:text-slate-100">{{ $event->title }}@if ($event->location) · {{ $event->location->name }}@endif</span>
                                @if ($line !== null && $line !== '')
                                    @if ($mode === BulkEdit::MODE_AUDIENCE)
                                        <span class="mt-1 block text-sm text-slate-700 dark:text-slate-200 [&_b]:font-bold [&_em]:italic [&_i]:italic [&_ol]:list-decimal [&_ol]:pl-5 [&_strong]:font-bold [&_u]:underline [&_ul]:my-1 [&_ul]:list-disc [&_ul]:pl-5">{!! \App\Support\SimpleRichText::toHtml($line) !!}</span>
                                    @else
                                        <span class="mt-1 block text-sm text-slate-700 dark:text-slate-200">{{ $line }}</span>
                                    @endif
                                @else
                                    <span class="mt-1 block text-sm italic text-slate-500 dark:text-slate-400">{{ $mode === BulkEdit::MODE_AUDIENCE ? __('Texto padrão do tipo') : __('Nada marcado') }}</span>
                                @endif
                            </label>
                        </div>
                        <div class="flex shrink-0 gap-1">
                            @if ($own !== null)
                                <button type="button" wire:click="copyFrom({{ $event->id }})" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl px-3 text-sm font-semibold text-slate-700 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-200 dark:hover:bg-slate-900">
                                    <x-nexus.glyph name="copy" class="h-4 w-4" />
                                    {{ __('Usar este texto') }}
                                </button>
                            @endif
                            <a href="{{ route('agenda.events.edit', $event->id) }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-primary-700 underline underline-offset-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-primary-300">{{ __('Abrir') }}</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    @endif
</div>
