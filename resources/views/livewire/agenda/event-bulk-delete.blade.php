@php
    $tz = config('app.timezone');
    $selectedCount = count($selected);
    $tabBtn = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg px-4 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500';
    $tabOn = 'bg-primary-600 text-white shadow-sm';
    $tabOff = 'text-slate-600 hover:bg-white/60 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/60 dark:hover:text-slate-100';
    $ghostBtn = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:hover:bg-slate-900';
    $statusTone = fn ($event) => match ($event->status) {
        'published' => 'bg-emerald-100 text-emerald-800',
        'pending_approval' => 'bg-amber-100 text-amber-950',
        'cancelled', 'rejected' => 'bg-red-100 text-red-800',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp

<div class="space-y-6" data-tour="bulk-delete-page" data-tour-tab="{{ $tab }}">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-50">{{ __('Excluir eventos em lote') }}</h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-600 dark:text-slate-300">{{ __('Busque e marque os eventos da regional ativa, ou use Duplicados para achar cópias do mesmo evento. A exclusão é definitiva e fica no registo de auditoria com o motivo.') }}</p>
            <x-nexus.screen-tour id="event-bulk-delete" />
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

    <div role="tablist" aria-label="{{ __('Modo') }}" data-tour="bulk-delete-tabs" class="inline-grid grid-cols-2 gap-1 rounded-xl border border-slate-200 bg-slate-100 p-1 dark:border-slate-800 dark:bg-slate-900">
        <button type="button" role="tab" wire:click="setTab('busca')" aria-selected="{{ $tab === 'busca' ? 'true' : 'false' }}" class="{{ $tabBtn }} {{ $tab === 'busca' ? $tabOn : $tabOff }}">
            <x-nexus.glyph name="search" class="h-4 w-4" />
            {{ __('Buscar') }}
        </button>
        <button type="button" role="tab" wire:click="setTab('duplicados')" aria-selected="{{ $tab === 'duplicados' ? 'true' : 'false' }}" class="{{ $tabBtn }} {{ $tab === 'duplicados' ? $tabOn : $tabOff }}">
            <x-nexus.glyph name="layers" class="h-4 w-4" />
            {{ __('Duplicados') }}
        </button>
    </div>

    <section data-tour="bulk-delete-filters" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr)_minmax(0,1.2fr)_minmax(0,1fr)_minmax(0,1fr)] lg:items-end dark:border-slate-800 dark:bg-slate-950">
        @if ($tab === 'busca')
            <label class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
                {{ __('Título ou local') }}
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="{{ __('Ex.: Batismo, Jardim Santo Eduardo') }}" class="mt-1 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-base dark:border-slate-600 dark:bg-slate-950" />
            </label>
            <div class="text-sm font-semibold text-slate-800 dark:text-slate-100">
                {{ __('Tipo') }}
                <div class="mt-1">
                    <x-nexus.searchable-select
                        wire:model.live="typeFilter"
                        placeholder="{{ __('Todos os tipos') }}"
                        search-placeholder="{{ __('Buscar tipo...') }}"
                        :options="[['value' => '', 'label' => __('Todos os tipos')], ...$eventTypes->map(fn ($type) => ['value' => (string) $type->id, 'label' => $type->name])->all()]"
                    />
                </div>
            </div>
        @else
            <p class="text-sm leading-relaxed text-slate-600 sm:col-span-2 dark:text-slate-300">
                {{ __('Duplicado = mesmo dia e hora, mesmo tipo e mesmo local (ou mesmo título quando não tem local). Em cada grupo fica o evento da série ou o cadastrado primeiro; os outros vêm sugeridos para excluir.') }}
            </p>
        @endif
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
        <div class="sticky top-2 z-10 flex flex-col gap-2 rounded-2xl border border-slate-200 bg-white/95 p-3 shadow-sm backdrop-blur sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-950/95">
            <p class="text-sm text-slate-700 dark:text-slate-200" aria-live="polite">
                <span class="font-semibold tabular-nums">{{ $selectedCount }}</span>
                {{ $selectedCount === 1 ? __('evento selecionado') : __('eventos selecionados') }}
            </p>
            <div class="flex flex-col gap-2 sm:flex-row">
                @if ($tab === 'busca' && $results->isNotEmpty())
                    <button type="button" wire:click="selectIds(@js($results->pluck('id')->all()))" class="{{ $ghostBtn }}">{{ __('Selecionar todos (:count)', ['count' => $results->count()]) }}</button>
                @elseif ($tab === 'duplicados' && $suggested !== [])
                    <button type="button" wire:click="selectIds(@js($suggested))" class="{{ $ghostBtn }}">{{ __('Selecionar sugeridos (:count)', ['count' => count($suggested)]) }}</button>
                @endif
                @if ($selectedCount > 0)
                    <button type="button" wire:click="clearSelection" class="{{ $ghostBtn }}">{{ __('Limpar seleção') }}</button>
                @endif
                <button
                    type="button"
                    data-tour="bulk-delete-confirm"
                    x-data
                    x-on:click="$dispatch('open-modal', 'bulk-delete')"
                    @disabled($selectedCount === 0)
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-red-600 px-4 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <x-nexus.glyph name="trash" class="h-4 w-4" />
                    {{ __('Excluir selecionados') }}
                </button>
            </div>
        </div>
        @error('selected') <x-nexus.alert tone="danger">{{ $message }}</x-nexus.alert> @enderror

        @if ($tab === 'busca')
            @if ($results->isEmpty())
                <div data-tour="bulk-delete-empty">
                <x-nexus.empty-state
                    title="{{ __('Nenhum evento encontrado') }}"
                    description="{{ __('Ajuste o texto, o tipo ou o período. Datas de séries não aparecem aqui: a série aparece uma vez, na primeira data.') }}"
                />
                </div>
            @else
                @if ($results->count() >= $maxResults)
                    <x-nexus.alert tone="info">{{ __('Mostrando os primeiros :max eventos. Refine a busca para ver os outros.', ['max' => $maxResults]) }}</x-nexus.alert>
                @endif
                <ul class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white dark:divide-slate-800 dark:border-slate-800 dark:bg-slate-950">
                    @foreach ($results as $event)
                        @include('livewire.agenda.partials.bulk-delete-row', ['event' => $event, 'selectable' => true, 'role' => null])
                    @endforeach
                </ul>
            @endif
        @else
            @if ($groups === [])
                <x-nexus.empty-state
                    title="{{ __('Nenhum duplicado neste período') }}"
                    description="{{ __('Não há dois eventos ativos com o mesmo dia, hora, tipo e local.') }}"
                />
            @else
                <p class="text-sm text-slate-600 dark:text-slate-300">
                    {{ trans_choice('{1} 1 grupo de duplicados.|[2,*] :count grupos de duplicados.', count($groups), ['count' => count($groups)]) }}
                </p>
                <div class="space-y-4">
                    @foreach ($groups as $group)
                        @php $keep = $group['keep']; @endphp
                        <section wire:key="dup-{{ md5($group['key']) }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950">
                            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-900">
                                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                    <span class="tabular-nums">{{ $keep->starts_at?->timezone($tz)->format('d/m/Y H:i') }}</span>
                                    · {{ $keep->eventType?->name ?? __('Sem tipo') }}
                                    · {{ $keep->location?->name ?? $keep->title }}
                                </h2>
                                <span class="inline-flex items-center rounded-full bg-red-600 px-2.5 py-0.5 text-xs font-semibold text-white tabular-nums">
                                    {{ count($group['events']) }} {{ __('cópias') }}
                                </span>
                            </header>
                            <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($group['events'] as $event)
                                    @php
                                        $isKeep = $event->is($keep);
                                        $isExtra = collect($group['extras'])->contains(fn ($extra) => $extra->is($event));
                                    @endphp
                                    @include('livewire.agenda.partials.bulk-delete-row', [
                                        'event' => $event,
                                        'selectable' => $isExtra,
                                        'role' => $isKeep ? 'keep' : ($isExtra ? 'extra' : 'series'),
                                    ])
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @endif
        @endif
    @endif

    <x-modal name="bulk-delete" :show="$errors->has('reason')" focusable maxWidth="md">
        <form wire:submit="deleteSelected" role="dialog" aria-modal="true" aria-labelledby="bulk-delete-title" class="bg-white dark:bg-slate-950" x-on:bulk-delete-done.window="$dispatch('close')">
            <header class="flex items-center justify-between gap-3 border-b border-slate-200 bg-red-50 px-4 py-4 dark:border-slate-800 dark:bg-red-950/40">
                <h2 id="bulk-delete-title" class="text-base font-semibold text-slate-900 dark:text-slate-100">
                    {{ trans_choice('{0} Nenhum evento selecionado|{1} Excluir 1 evento?|[2,*] Excluir :count eventos?', $selectedCount, ['count' => $selectedCount]) }}
                </h2>
                <button type="button" x-on:click="$dispatch('close')" aria-label="{{ __('Fechar') }}" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-300 dark:hover:bg-slate-900">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </header>
            <div class="space-y-4 px-4 py-5">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-700">
                        <x-nexus.glyph name="trash" class="h-6 w-6" />
                    </span>
                    <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                        {{ __('A exclusão é definitiva: os eventos saem da agenda, da lista de batismos em rascunho e dos relatórios. Séries selecionadas levam todas as suas datas.') }}
                    </p>
                </div>
                <label for="bulk-delete-reason" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Motivo (fica no registo de auditoria)') }}</label>
                <textarea id="bulk-delete-reason" wire:model="reason" rows="3" maxlength="500" placeholder="{{ __('Ex.: Eventos duplicados pela importação de 15/12.') }}" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"></textarea>
                @error('reason') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
            </div>
            <footer class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50 px-4 py-4 sm:flex-row sm:justify-end dark:border-slate-800 dark:bg-slate-900">
                <button type="button" x-on:click="$dispatch('close')" class="{{ $ghostBtn }}">{{ __('Cancelar') }}</button>
                <button type="submit" @disabled($selectedCount === 0) wire:loading.attr="disabled" wire:target="deleteSelected" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-red-600 px-4 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 disabled:opacity-50">
                    <x-nexus.glyph name="trash" class="h-4 w-4" />
                    <span wire:loading.remove wire:target="deleteSelected">{{ __('Excluir definitivamente') }}</span>
                    <span wire:loading wire:target="deleteSelected">{{ __('Excluindo…') }}</span>
                </button>
            </footer>
        </form>
    </x-modal>
</div>
