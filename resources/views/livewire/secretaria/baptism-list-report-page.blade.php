<div class="min-w-0 space-y-6" data-tour="baptism-page" data-tour-screen="{{ $screen }}">
    <header class="flex flex-col gap-4">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
            <div class="min-w-0 max-w-[68ch] space-y-1">
                <h1 class="text-balance text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">{{ __('Lista de Batismos e Diversos') }}</h1>
                <div class="flex flex-wrap items-center gap-x-3">
                    <p class="text-sm leading-6 text-slate-600 dark:text-slate-300" data-tour="baptism-context">
                        {{ __('Contexto:') }}
                        <span class="font-semibold text-slate-900 dark:text-slate-100">{{ $regional?->name ?? __('nenhuma regional selecionada') }}</span>
                    </p>
                    <x-nexus.screen-tour id="baptism-list" />
                </div>
            </div>
            <div role="tablist" aria-label="{{ __('Modos da lista') }}" data-tour="baptism-modes" class="grid grid-cols-3 gap-2 lg:flex lg:flex-wrap lg:justify-end">
                @foreach (['listagem' => [__('Listagem'), 'list'], 'visualizacao' => [__('Visualização'), 'eye'], 'versoes' => [__('Versões'), 'history']] as $key => [$label, $icon])
                    <button
                        type="button"
                        role="tab"
                        wire:click="setScreen('{{ $key }}')"
                        aria-selected="{{ $screen === $key ? 'true' : 'false' }}"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-3 py-2 text-center text-sm font-semibold leading-snug focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 {{ $screen === $key ? 'bg-primary-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:hover:bg-slate-900' }}"
                    >
                        <x-nexus.glyph :name="$icon" @class(['h-4 w-4', 'text-slate-400 dark:text-slate-500' => $screen !== $key]) />
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        @if (! $regional)
            <x-nexus.alert tone="warning">
                {{ __('Selecione uma regional no contexto do topo para gerar e gerir a lista de batismos.') }}
            </x-nexus.alert>
        @endif

        @if ($periodHint)
            <p class="max-w-[68ch] text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $periodHint }}</p>
        @endif

        {{-- Barra principal: data + gerar --}}
        <section aria-label="{{ __('Emissão da lista') }}" class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div class="grid w-full gap-3 sm:grid-cols-2 lg:max-w-xl">
                    <label for="baptism-issue-date" data-tour="baptism-date" class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
                        <span class="inline-flex items-center gap-1.5">
                            <x-nexus.glyph name="calendar" class="h-4 w-4 text-slate-400 dark:text-slate-500" />
                            {{ __('Data da lista') }}
                        </span>
                        <input
                            id="baptism-issue-date"
                            type="date"
                            wire:model.live="issue_date"
                            class="mt-1 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm tabular-nums text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-600 dark:bg-slate-950 dark:text-slate-100"
                        />
                    </label>
                    <div class="flex items-end" @if ($canMaintain) data-tour="baptism-generate" @endif>
                        <button
                            type="button"
                            x-data
                            x-on:click="$dispatch('open-modal', 'baptism-regenerate')"
                            wire:loading.attr="disabled"
                            wire:target="generate,generateNewRevision,resetSectionFilters,confirmApplySection"
                            @disabled(! $regional || $issueDateLabel === '')
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="generate,generateNewRevision,resetSectionFilters,confirmApplySection" class="inline-flex items-center gap-2">
                                <x-nexus.glyph name="refresh" class="h-4 w-4" />
                                {{ __('Gerar / atualizar') }}
                            </span>
                            <span wire:loading.flex wire:target="generate,generateNewRevision,resetSectionFilters,confirmApplySection" class="items-center gap-2">
                                <x-nexus.glyph name="spinner" class="h-4 w-4 animate-spin" />
                                {{ __('A gerar…') }}
                            </span>
                        </button>
                    </div>
                </div>

                <div
                    class="w-full lg:w-auto"
                    x-data="{ openActions: false }"
                    data-tour="baptism-actions"
                >
                    <button
                        type="button"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-800 sm:hidden dark:border-slate-700 dark:text-slate-100"
                        @click="openActions = !openActions"
                        :aria-expanded="openActions"
                    >
                        {{ __('Mais ações') }}
                        <svg class="h-4 w-4 transition" :class="{ 'rotate-180': openActions }" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 9l6 6 6-6" /></svg>
                    </button>
                    <div
                        class="mt-2 grid gap-2 sm:mt-0 sm:grid-cols-2 lg:flex lg:flex-wrap"
                        :class="openActions ? 'grid' : 'hidden sm:grid lg:flex'"
                    >
                        @php
                            $actionButton = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:hover:bg-slate-900';
                            $actionIcon = 'h-4 w-4 text-slate-500 dark:text-slate-400';
                        @endphp
                        <button type="button" x-data x-on:click="$dispatch('open-modal', 'baptism-new-revision')" @disabled(! $regional || $issueDateLabel === '') @if ($canMaintain) data-tour="baptism-new-revision" @endif class="{{ $actionButton }}">
                            <x-nexus.glyph name="file-plus" class="{{ $actionIcon }}" />
                            {{ __('Nova revisão Rn') }}
                        </button>
                        <button type="button" x-data x-on:click="$dispatch('open-modal', 'baptism-reset-periods')" @disabled(! $regional || $issueDateLabel === '') @if ($canMaintain) data-tour="baptism-reset-periods" @endif class="{{ $actionButton }}">
                            <x-nexus.glyph name="calendar" class="{{ $actionIcon }}" />
                            {{ __('Atualizar datas') }}
                        </button>
                        @if ($report)
                            <a href="{{ route('secretaria.baptism-list.pdf', $report) }}" target="_blank" rel="noopener" data-tour="baptism-pdf" class="{{ $actionButton }}">
                                <x-nexus.glyph name="download" class="h-4 w-4 text-rose-600 dark:text-rose-400" />
                                {{ __('Baixar PDF') }}
                            </a>
                            <a href="{{ route('secretaria.baptism-list.pdf', [$report, 'modelo' => 'destaque']) }}" target="_blank" rel="noopener" title="{{ __('Mesmo conteúdo com visual novo, para partilhar no WhatsApp ou ler no telemóvel') }}" data-tour="baptism-pdf-highlight" class="{{ $actionButton }}">
                                <x-nexus.glyph name="sparkle" class="h-4 w-4 text-amber-500 dark:text-amber-400" />
                                {{ __('Baixar PDF Destaque') }}
                            </a>
                            <a href="{{ route('secretaria.baptism-list.docx', $report) }}" data-tour="baptism-word" class="{{ $actionButton }}">
                                <x-nexus.glyph name="file-word" class="h-4 w-4 text-primary-600 dark:text-primary-400" />
                                {{ __('Baixar Word') }}
                            </a>
                            @if ($canShare)
                                @include('livewire.secretaria.partials.baptism-list-share')
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </section>

        @if ($regional)
            @include('livewire.secretaria.partials.baptism-list-generate-confirm')
        @endif
    </header>

    @if (session('status'))
        <x-nexus.alert tone="success">{{ session('status') }}</x-nexus.alert>
    @endif

    @if (($staleBulletinCount ?? 0) > 0 && $screen === 'listagem')
        <x-nexus.alert tone="warning">
            {{ trans_choice(
                '{1} Há :count aviso/alteração/coleta no boletim que ainda não está nesta lista. Clique em Gerar / atualizar para trazer.|[2,*] Há :count avisos/alterações/coletas no boletim que ainda não estão nesta lista. Clique em Gerar / atualizar para trazer.',
                $staleBulletinCount,
                ['count' => $staleBulletinCount]
            ) }}
        </x-nexus.alert>
    @endif

    @php
        $autoSync = $report && $report->status === \App\Models\BaptismListReport::STATUS_DRAFT && is_array($report->meta['auto_sync'] ?? null)
            ? $report->meta['auto_sync']
            : null;
    @endphp
    @if ($autoSync && $screen !== 'versoes')
        <x-nexus.alert tone="info">
            {{ __('Lista atualizada automaticamente em :at porque o evento ":event" mudou na agenda.', [
                'at' => \Illuminate\Support\Carbon::parse($autoSync['at'])->timezone(config('app.timezone'))->format('d/m H:i'),
                'event' => $autoSync['event_title'] ?? '',
            ]) }}
            @if (($autoSync['checks_cleared'] ?? 0) > 0)
                {{ trans_choice('{1} A verificação feita antes foi apagada; confira de novo.|[2,*] As :count verificações feitas antes foram apagadas; confira de novo.', $autoSync['checks_cleared'], ['count' => $autoSync['checks_cleared']]) }}
            @endif
        </x-nexus.alert>
    @endif

    @if ($openAnnotationCount > 0 && $screen !== 'versoes')
        <section aria-labelledby="open-annotations-heading" data-tour="baptism-annotations-banner" class="flex flex-col gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-rose-900 dark:bg-rose-950/40">
            <div class="flex min-w-0 items-start gap-3">
                <span class="inline-flex h-8 min-w-8 shrink-0 items-center justify-center rounded-full bg-rose-600 px-2 text-sm font-semibold tabular-nums text-white">{{ $openAnnotationCount }}</span>
                <div class="min-w-0">
                    <h2 id="open-annotations-heading" class="text-sm font-semibold text-rose-950 dark:text-rose-100">
                        {{ trans_choice('{1} 1 ajuste em aberto apontado no link de revisão|[2,*] :count ajustes em aberto apontados no link de revisão', $openAnnotationCount, ['count' => $openAnnotationCount]) }}
                    </h2>
                    <p class="mt-0.5 text-sm text-rose-900 dark:text-rose-200">{{ __('Os pontos aparecem numerados na folha. Corrija e marque cada um como resolvido.') }}</p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                @if ($screen !== 'visualizacao')
                    <button type="button" wire:click="setScreen('visualizacao')" class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl bg-white px-3 text-sm font-semibold text-rose-800 shadow-sm ring-1 ring-inset ring-rose-200 hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:bg-slate-950 dark:text-rose-200 dark:ring-rose-900">
                        <x-nexus.glyph name="eye" class="h-4 w-4" />
                        {{ __('Ver na folha') }}
                    </button>
                @endif
                <a href="#ajustes-apontados" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-rose-600 px-3 text-sm font-semibold text-white hover:bg-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">{{ __('Ver a lista de ajustes') }}</a>
            </div>
        </section>
    @endif

    @if ($pendingItems->isNotEmpty() && $screen !== 'versoes')
        <section aria-labelledby="pending-baptism-heading" data-tour="baptism-pending" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 dark:border-amber-900 dark:bg-amber-950/40">
            <h2 id="pending-baptism-heading" class="flex items-center gap-2 text-sm font-semibold text-amber-950 dark:text-amber-100">
                <x-nexus.glyph name="alert" class="h-4 w-4 shrink-0" />
                {{ __('Para aprovar') }}
            </h2>
            <p class="mt-1 text-sm text-amber-950 dark:text-amber-100">{{ __('Estes itens entram na lista, mas o evento ainda não foi publicado.') }}</p>
            <ul class="mt-3 space-y-2 text-sm text-amber-950 dark:text-amber-100">
                @foreach ($pendingItems as $item)
                    <li class="rounded-lg bg-amber-100/70 px-3 py-2 dark:bg-amber-950/50">{{ trim((($item->payload['date'] ?? '').' '.($item->payload['time'] ?? ''))) }} · {{ $item->payload['title'] ?? $item->payload['location_label'] ?? 'Item' }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @include('livewire.secretaria.partials.baptism-list-confirm')

    @if ($screen !== 'visualizacao')
        @include('livewire.secretaria.partials.baptism-list-annotations')
    @endif

    @if ($canDeleteLists)
        @include('livewire.secretaria.partials.baptism-list-delete-modal')
    @endif

    @if ($screen === 'versoes')
        @include('livewire.secretaria.partials.baptism-list-revisions')
    @elseif ($report && $screen === 'visualizacao')
        @include('livewire.secretaria.partials.baptism-list-preview')
    @elseif ($report)
        @php
            $regionalName = \App\Services\BaptismListReportBuilder::regionalDisplayName(
                $regional?->name ?? $report->regional?->name
            );
        @endphp
        <div @class(['grid items-start gap-5', 'xl:grid-cols-[minmax(0,1fr)_minmax(24rem,42%)]' => $sheetHtml])>
        <div class="min-w-0 space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between" data-tour="baptism-summary">
            <p class="text-sm text-slate-600 dark:text-slate-300">
                {{ __('Emissão') }} {{ $report->issue_date->format('d/m/Y') }} · R{{ sprintf('%02d', $report->revision) }} · {{ $hiddenCount }} {{ __('item(ns) oculto(s)') }}
            </p>
            @unless ($sheetHtml)
                <button type="button" wire:click="toggleSheetPreview" class="hidden min-h-11 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-800 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 xl:inline-flex dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                    <x-nexus.glyph name="eye" class="h-4 w-4 text-primary-600" />
                    {{ __('Mostrar pré-visualização ao lado') }}
                </button>
            @endunless
            <button type="button" wire:click="hideBras" wire:confirm="{{ __('Ocultar todos os itens do Brás? Saem da visualização, do PDF e do Word. Pode mostrá-los de novo item a item.') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl px-3 text-sm font-semibold text-primary-700 underline underline-offset-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-primary-300">{{ __('Ocultar todos Brás') }}</button>
        </div>

        @if ($pdfAdjustments !== [])
            <x-nexus.alert tone="info">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between" data-tour="baptism-pdf-adjustments">
                    <div class="min-w-0">
                        <p class="font-semibold">{{ __('Ajustes no PDF e no Word desta lista') }}</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-5">
                            @foreach ($pdfAdjustments as $line)
                                <li>{{ $line }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @if ($canMaintain)
                        <button
                            type="button"
                            wire:click="resetPdfAdjustments"
                            wire:confirm="{{ __('Voltar tudo ao padrão? A ordem das secções, os modelos por secção, as quebras de página e o texto da coleta desta lista voltam ao padrão.') }}"
                            class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                        >{{ __('Voltar tudo ao padrão') }}</button>
                    @endif
                </div>
            </x-nexus.alert>
        @endif

        @php $canSort = $canMaintain && count($displayBlocks) > 1; @endphp
        @if ($canSort)
            <div class="flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-900" data-tour="baptism-sort">
                <p class="flex items-start gap-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    <x-nexus.glyph name="grip" class="mt-0.5 h-4 w-4 text-slate-400" />
                    {{ __('Arraste uma secção pela pega ou use as setas para mudar a ordem no PDF e no Word. A ordem vale também para as próximas listas desta regional.') }}
                </p>
                @if ($sectionOrderCustom)
                    <button
                        type="button"
                        wire:click="resetSectionOrder"
                        wire:confirm="{{ __('Voltar à ordem padrão? As secções desta lista e das próximas listas da regional voltam à ordem original.') }}"
                        class="inline-flex min-h-11 shrink-0 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                    >
                        <x-nexus.glyph name="undo" class="h-4 w-4" />
                        {{ __('Voltar à ordem padrão') }}
                    </button>
                @endif
            </div>
        @endif

        @if ($canMaintain && $report)
            <details data-tour="baptism-add-section" class="group rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950" @if ($errors->has('newSectionTypeId') || $errors->has('newCategoryName')) open @endif>
                <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-2 px-4 py-3 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <span class="inline-flex items-center gap-2">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-primary-50 text-base leading-none text-primary-700 dark:bg-primary-950 dark:text-primary-300" aria-hidden="true">+</span>
                        {{ __('Adicionar secção') }}
                    </span>
                    <svg class="h-4 w-4 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 9l6 6 6-6" /></svg>
                </summary>
                <div class="space-y-4 border-t border-slate-200 px-4 py-4 dark:border-slate-800">
                    <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                        {{ __('A secção aparece já, mesmo sem eventos, e fica para as próximas listas desta regional. Os eventos do tipo entram quando estiverem marcados para o boletim e a lista for atualizada.') }}
                    </p>
                    @php $addButton = 'inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 disabled:opacity-50 sm:w-48 dark:focus-visible:ring-offset-slate-950'; @endphp
                    <form wire:submit="addTypeSection" class="space-y-1">
                        <label for="new-section-type" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Tipo de evento já cadastrado') }}</label>
                        @if ($addableTypes->isEmpty())
                            <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('Todos os tipos já têm secção nesta lista.') }}</p>
                        @else
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-stretch">
                                <div class="min-w-0 flex-1">
                                    <x-nexus.searchable-select
                                        id="new-section-type"
                                        wire:model="newSectionTypeId"
                                        placeholder="{{ __('Escolha o tipo') }}"
                                        search-placeholder="{{ __('Buscar tipo...') }}"
                                        :options="$addableTypes->map(fn ($type) => ['value' => (string) $type->id, 'label' => $type->name])->values()->all()"
                                    />
                                </div>
                                <button type="submit" wire:loading.attr="disabled" wire:target="addTypeSection" class="{{ $addButton }} bg-primary-600 text-white">{{ __('Adicionar secção') }}</button>
                            </div>
                        @endif
                        @error('newSectionTypeId') <p class="text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                    </form>
                    @if ($canCreateCategory)
                        <form wire:submit="createSectionCategory" class="space-y-1 border-t border-dashed border-slate-200 pt-4 dark:border-slate-800">
                            <label for="new-category-name" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Ou cadastre uma categoria nova') }}</label>
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-stretch">
                                <input id="new-category-name" type="text" wire:model="newCategoryName" maxlength="120" placeholder="{{ __('Ex.: Reunião de Porteiros') }}" aria-describedby="new-category-help" class="min-h-11 min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-3 text-base dark:border-slate-800 dark:bg-slate-950" />
                                <button type="submit" wire:loading.attr="disabled" wire:target="createSectionCategory" class="{{ $addButton }} border border-slate-200 bg-white text-slate-900 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">{{ __('Criar e adicionar') }}</button>
                            </div>
                            <p id="new-category-help" class="text-xs text-slate-500 dark:text-slate-400">{{ __('Vira um tipo de evento novo, já marcado para o boletim. Fica disponível na agenda para todas as regionais.') }}</p>
                            @error('newCategoryName') <p class="text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                        </form>
                    @endif
                </div>
            </details>
        @endif

        @include('livewire.secretaria.partials.baptism-list-visibility-confirm')

        <div class="space-y-5" @if ($canSort) x-data x-sort="$wire.sortSections($item, $position)" @endif>
        @foreach ($displayBlocks as $block)
            @php
                $section = $block['key'];
                $items = $block['items'];
                $isRegionalMeetings = $block['type'] === 'regional_meetings';
                $isTextSection = in_array($section, $textSections, true);
                $sectionTitle = $isRegionalMeetings
                    ? ('Reuniões Regionais'.($regionalName ? ' - '.$regionalName : ''))
                    : ($sectionTitles[$section] ?? $section);
                $filter = $sectionFilters[$section] ?? null;
                $first = $items->first();
                $audienceIntro = ! $isRegionalMeetings && ($sectionModels[$section]['model'] ?? null) === \App\Services\BaptismListSectionModels::TABLE_DESCRIPTION
                    ? \App\Services\BaptismListSectionModels::description($report, $section, $items)
                    : null;
                $audienceGroups = ! $isRegionalMeetings && in_array($sectionModels[$section]['model'] ?? null, [\App\Services\BaptismListSectionModels::TABLE_DESCRIPTION, \App\Services\BaptismListSectionModels::TEXT], true)
                    ? \App\Services\BaptismListSectionModels::audienceGroups($report, $section, $items->where('is_visible', true))
                    : [];
                $sectionHidden = $block['hidden'];
                $visibleCount = $items->where('is_visible', true)->count();
                $hiddenItemCount = $items->count() - $visibleCount;
                $confirmSection = fn (bool $hide, string $kind = 'section') => '$dispatch(\'baptism-visibility\', '.\Illuminate\Support\Js::from([
                    'method' => $hide
                        ? ($isRegionalMeetings ? 'hideRegionalMeetings' : 'hideSection')
                        : ($isRegionalMeetings ? 'showRegionalMeetings' : 'showSection'),
                    'args' => $isRegionalMeetings ? [] : [$section],
                    'hide' => $hide,
                    'kind' => $kind,
                    'label' => $sectionTitle,
                ]).')';
            @endphp

            <section wire:key="baptism-section-{{ $section }}" @if ($canSort) x-sort:item="@js($section)" @endif class="min-w-0 overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950">
                @php
                    $sortButton = 'inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-slate-700 hover:bg-black/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-not-allowed disabled:opacity-30 disabled:hover:bg-transparent dark:text-slate-200';
                @endphp
                <div data-tour="baptism-section-header" @class([
                    'flex items-center gap-1 border-b border-black/10 dark:border-slate-700',
                    'px-1 py-0.5' => $canSort,
                    'justify-center px-4 py-3' => ! $canSort,
                    'bg-slate-100 dark:bg-slate-900' => $sectionHidden,
                    'bg-[#B3DDF2]' => ! $sectionHidden,
                ])>
                    @if ($canSort)
                        <button type="button" x-sort:handle class="{{ $sortButton }} cursor-grab active:cursor-grabbing" title="{{ __('Arrastar para mudar a ordem') }}" aria-label="{{ __('Arrastar :section', ['section' => $sectionTitle]) }}">
                            <x-nexus.glyph name="grip" class="h-5 w-5" />
                        </button>
                    @endif
                    <div class="min-w-0 flex-1 py-1 text-center">
                        <h2 class="text-balance text-sm font-bold leading-snug {{ $sectionHidden ? 'text-slate-600 dark:text-slate-300' : 'text-black' }}">{{ $sectionTitle }}</h2>
                        @if ($items->isNotEmpty())
                            <p class="mt-1 flex flex-wrap items-center justify-center gap-1.5" data-tour="baptism-section-counts">
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-200 tabular-nums">
                                    <x-nexus.glyph name="eye" class="h-3.5 w-3.5" />
                                    {{ $visibleCount }} {{ $visibleCount === 1 ? __('visível') : __('visíveis') }}
                                </span>
                                <span @class([
                                    'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset tabular-nums',
                                    'bg-red-600 text-white ring-red-700' => $hiddenItemCount > 0,
                                    'bg-white text-slate-600 ring-slate-200' => $hiddenItemCount === 0,
                                ])>
                                    <x-nexus.glyph name="eye-off" class="h-3.5 w-3.5" />
                                    {{ $hiddenItemCount }} {{ $hiddenItemCount === 1 ? __('oculto') : __('ocultos') }}
                                </span>
                            </p>
                        @endif
                    </div>
                    @if ($canSort)
                        <button type="button" wire:click="moveSection(@js($section), 'up')" @disabled($loop->first) class="{{ $sortButton }}" title="{{ __('Subir') }}" aria-label="{{ __('Subir :section', ['section' => $sectionTitle]) }}">
                            <x-nexus.glyph name="chevron-up" class="h-5 w-5" />
                        </button>
                        <button type="button" wire:click="moveSection(@js($section), 'down')" @disabled($loop->last) class="{{ $sortButton }}" title="{{ __('Descer') }}" aria-label="{{ __('Descer :section', ['section' => $sectionTitle]) }}">
                            <x-nexus.glyph name="chevron-down" class="h-5 w-5" />
                        </button>
                    @endif
                </div>
                <div class="p-4 sm:p-5">
                @if ($sectionHidden)
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                            {{ __('Secção oculta: não entra na visualização, no PDF nem no Word.') }}
                            @if ($items->isNotEmpty())
                                {{ $items->count() }} {{ $items->count() === 1 ? __('item fica guardado') : __('itens ficam guardados') }}.
                            @endif
                            {{ __('Eventos novos desta secção também entram ocultos ao atualizar a lista.') }}
                        </p>
                        <button type="button" x-data x-on:click="{{ $confirmSection(false) }}" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-xl border border-red-600 bg-red-600 px-4 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
                            <x-nexus.glyph name="eye" class="h-4 w-4" />
                            {{ __('Mostrar secção') }}
                        </button>
                    </div>
                @else
                @if (in_array($section, $addedSections, true) && $items->isEmpty())
                    <div class="mb-4 flex flex-col gap-3 rounded-xl border border-dashed border-slate-300 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-slate-700">
                        <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ __('Secção adicionada à mão, ainda sem eventos neste período. Não sai no PDF nem no Word enquanto estiver vazia.') }}</p>
                        @if ($canMaintain)
                            <button type="button" wire:click="removeAddedSection(@js($section))" wire:confirm="{{ __('Remover esta secção da lista e das próximas listas da regional? O tipo de evento continua cadastrado.') }}" class="inline-flex min-h-11 shrink-0 items-center justify-center whitespace-nowrap rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">{{ __('Remover secção') }}</button>
                        @endif
                    </div>
                @endif
                <div class="mb-4 space-y-3" @if ($filter) x-data="{ filtersOpen: false }" @endif>
                    @if (in_array($section, $longSections, true))
                        <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ __('Janela padrão longa (~2,5 / 3 meses)') }}</p>
                    @elseif ($filter)
                        <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ __('Janela padrão: até fim do mês seguinte ao início da lista') }}</p>
                    @endif

                    @if ($filter)
                        <button
                            type="button"
                            @if ($canMaintain) data-tour="baptism-section-period" @endif
                            class="inline-flex min-h-11 w-full items-center justify-between rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-800 sm:hidden dark:border-slate-700 dark:text-slate-100"
                            @click="filtersOpen = !filtersOpen"
                            :aria-expanded="filtersOpen"
                        >
                            {{ __('Período da secção') }}
                            <svg class="h-4 w-4 transition" :class="{ 'rotate-180': filtersOpen }" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 9l6 6 6-6" /></svg>
                        </button>

                        <div
                            @if ($canMaintain) data-tour="baptism-section-period" @endif
                            class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] lg:items-end"
                            :class="filtersOpen ? 'grid' : 'hidden sm:grid'"
                        >
                            <label class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
                                {{ __('De') }}
                                <input type="date" wire:model="sectionFilters.{{ $section }}.from" class="mt-1 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm tabular-nums dark:border-slate-600 dark:bg-slate-950" />
                            </label>
                            <label class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
                                {{ __('Até') }}
                                <input type="date" wire:model="sectionFilters.{{ $section }}.to" class="mt-1 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm tabular-nums dark:border-slate-600 dark:bg-slate-950" />
                            </label>
                            <button type="button" x-data x-on:click="$wire.periodSection = @js($section); $dispatch('open-modal', 'baptism-apply-period')" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">{{ __('Aplicar período') }}</button>
                        </div>
                    @endif

                    <div class="flex flex-col gap-2 sm:flex-row" @if ($canMaintain) data-tour="baptism-section-visibility" @endif>
                        <button type="button" x-data x-on:click="{{ $confirmSection(true) }}" class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl border border-slate-200 px-3 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700">
                            <x-nexus.glyph name="eye-off" class="h-4 w-4" />
                            {{ __('Ocultar secção') }}
                        </button>
                        @if ($hiddenItemCount > 0)
                            <button type="button" x-data x-on:click="{{ $confirmSection(false, 'all') }}" class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl border border-red-600 bg-red-600 px-3 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
                                <x-nexus.glyph name="eye" class="h-4 w-4" />
                                {{ __('Mostrar todos') }} ({{ $hiddenItemCount }})
                            </button>
                        @endif
                    </div>

                    @if ($canMaintain && $items->isNotEmpty())
                        @php
                            $sm = \App\Services\BaptismListSectionModels::class;
                            $breakMode = $pageBreaks[$section] ?? 'auto';
                            $layoutMode = in_array($section, $groupedSections, true) ? 'agrupado' : 'padrao';
                            $model = $sectionModels[$section] ?? null;
                            $isTextModel = ($model['model'] ?? null) === $sm::TEXT;
                            $toolbar = [[
                                'label' => __('Quebra no PDF antes desta secção'),
                                'caption' => __('Quebra no PDF'),
                                'icon' => 'page-break',
                                'options' => collect(['auto' => [__('Auto'), __('Automática'), 'sparkle'], 'column' => [__('Coluna'), __('Nova coluna'), 'columns'], 'page' => [__('Página'), __('Nova página'), 'document']])
                                    ->map(fn ($o, $mode) => ['label' => $o[0], 'title' => $o[1], 'icon' => $o[2], 'active' => $breakMode === $mode, 'action' => "setPageBreak('{$section}', '{$mode}')"])->values()->all(),
                            ]];
                            if (in_array($section, $groupableSections, true)) {
                                $toolbar[] = [
                                    'label' => __('Modelo no PDF e no Word'),
                                    'caption' => __('Layout'),
                                    'icon' => 'layout',
                                    'options' => collect(['agrupado' => [__('Agrupado'), 'layers'], 'padrao' => [__('Desagrupado'), 'rows']])
                                        ->map(fn ($o, $mode) => ['label' => $o[0], 'title' => $o[0], 'icon' => $o[1], 'active' => $layoutMode === $mode, 'action' => "setLayout('{$section}', '{$mode}')"])->values()->all(),
                                ];
                            }
                            if ($model) {
                                $models = [
                                    $sm::TABLE => [__('Tabela'), __('Tabela'), 'table'],
                                    $sm::TABLE_DESCRIPTION => [__('Com descrição'), __('Tabela com descrição'), 'table-text'],
                                    $sm::TEXT => [__('Texto'), __('Texto sem tabela'), 'text'],
                                ];
                                $toolbar[] = [
                                    'label' => __('Modelo da secção'),
                                    'caption' => __('Modelo'),
                                    'icon' => 'table',
                                    'options' => collect($models)
                                        ->map(fn ($o, $value) => ['label' => $o[0], 'title' => $o[1], 'icon' => $o[2], 'active' => $model['model'] === $value, 'action' => "setSectionModel('{$section}', '{$value}')"])->values()->all(),
                                ];
                                if (! ($isTextModel && $isRegionalMeetings)) {
                                    $toolbar[] = [
                                        'label' => __('Coluna de marcação (quem atende)'),
                                        'caption' => __('Marcação'),
                                        'icon' => 'person',
                                        'options' => [
                                            ['label' => __('Mostrar'), 'title' => __('Mostrar quem atende'), 'icon' => 'eye', 'active' => $model['marking'], 'action' => "setSectionMarking('{$section}', true)"],
                                            ['label' => __('Ocultar'), 'title' => __('Ocultar quem atende'), 'icon' => 'eye-off', 'active' => ! $model['marking'], 'action' => "setSectionMarking('{$section}', false)"],
                                        ],
                                    ];
                                }
                            }
                            $hints = array_values(array_filter([
                                $breakMode === 'column' ? __('Se a secção já estiver na coluna da direita, passa para a página seguinte.') : null,
                                $layoutMode === 'agrupado' && in_array($section, $groupableSections, true)
                                    ? ($isRegionalMeetings
                                        ? __('Agrupado: cada tipo de reunião regional na sua faixa, com as reuniões desse tipo juntas.')
                                        : __('Agrupado: os eventos desta secção ficam sob um título e uma descrição; mesma data e horário numa célula só.'))
                                    : (in_array($section, $groupableSections, true)
                                        ? ($isRegionalMeetings
                                            ? __('Desagrupado: faixa Reuniões Regionais e cada reunião com o título sublinhado em negrito, a sua descrição e a sua linha.')
                                            : __('Desagrupado: sem a faixa da secção; cada evento com o título completo sublinhado em negrito, a sua descrição e a sua linha.'))
                                        : null),
                                $model ? match ($model['model']) {
                                    $sm::TEXT => $isRegionalMeetings
                                        ? __('Texto: cada reunião sai em parágrafo, sem tabela.')
                                        : __('Texto: sem tabela; cada evento numa linha com data, dia, hora e local.'),
                                    $sm::TABLE => __('Tabela: título e linhas de data, dia, hora e local, sem descrição.'),
                                    default => __('Tabela com descrição: o texto de público do evento (ou a descrição dele) sai abaixo do título.'),
                                } : null,
                            ]));
                            $buttonOn = 'bg-primary-600 text-white';
                            $buttonOff = 'border border-slate-200 bg-white text-slate-800 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100';
                            $buttonBase = 'inline-flex min-h-9 items-center justify-center rounded-lg px-3 py-1.5 text-center text-xs font-semibold leading-snug focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500';
                        @endphp
                        <div data-tour="baptism-section-tools" class="space-y-2.5 rounded-2xl border border-slate-200 bg-gradient-to-b from-white to-slate-50 p-2.5 shadow-sm dark:border-slate-700 dark:from-slate-900 dark:to-slate-950">
                        <div class="flex flex-wrap items-end gap-x-3 gap-y-2.5">
                            @foreach ($toolbar as $index => $group)
                                @if ($index > 0)
                                    <span aria-hidden="true" class="hidden h-8 w-px self-end bg-slate-200 sm:block dark:bg-slate-700"></span>
                                @endif
                                <div role="group" aria-label="{{ $group['label'] }}" class="flex min-w-0 flex-col gap-1">
                                    <p class="flex items-center gap-1 px-0.5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400" title="{{ $group['label'] }}">
                                        <x-nexus.glyph :name="$group['icon']" class="h-3.5 w-3.5" />
                                        {{ $group['caption'] }}
                                    </p>
                                    <div class="inline-flex gap-0.5 rounded-lg bg-slate-100 p-0.5 ring-1 ring-inset ring-slate-200 dark:bg-slate-800 dark:ring-slate-700">
                                        @foreach ($group['options'] as $option)
                                            <button
                                                type="button"
                                                wire:click="{{ $option['action'] }}"
                                                wire:loading.attr="disabled"
                                                aria-pressed="{{ $option['active'] ? 'true' : 'false' }}"
                                                title="{{ $option['title'] }}"
                                                aria-label="{{ $option['title'] }}"
                                                @class([
                                                    'inline-flex h-8 min-w-8 items-center justify-center rounded-md px-2 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500',
                                                    'bg-white text-primary-700 shadow-sm ring-1 ring-slate-200 dark:bg-primary-600 dark:text-white dark:ring-primary-500' => $option['active'],
                                                    'text-slate-600 hover:bg-white/70 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-white' => ! $option['active'],
                                                ])
                                            >
                                                <x-nexus.glyph :name="$option['icon']" @class(['h-4 w-4', 'text-primary-600 dark:text-white' => $option['active'], 'text-slate-400 dark:text-slate-400' => ! $option['active']]) />
                                                <span class="sr-only">{{ $option['label'] }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if ($model)
                            @php
                                $regionalModel = $sm::regionalConfig($regionalSectionModels, $section);
                                $isModelDefault = $regionalModel === ['model' => $model['model'], 'marking' => $model['marking']];
                            @endphp
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 border-t border-slate-200 px-1 pt-2 dark:border-slate-700" data-tour="baptism-section-default">
                                @if ($isModelDefault)
                                    <p class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700 dark:text-emerald-400">
                                        <x-nexus.glyph name="check" class="h-3.5 w-3.5" />
                                        {{ __('Modelo e marcação são o padrão da regional.') }}
                                    </p>
                                @else
                                    <button type="button" wire:click="saveSectionModelDefault('{{ $section }}')" wire:loading.attr="disabled" class="{{ $buttonBase }} {{ $buttonOff }} gap-1.5">
                                        <x-nexus.glyph name="check" class="h-3.5 w-3.5" />
                                        {{ __('Definir como padrão') }}
                                    </button>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ __('Padrão atual: :model, marcação :marking. Vale para as próximas listas da regional.', [
                                            'model' => __($sm::label($regionalModel['model'])),
                                            'marking' => $regionalModel['marking'] ? __('visível') : __('oculta'),
                                        ]) }}
                                    </p>
                                @endif
                            </div>
                        @endif

                        @if ($hints !== [])
                            <div class="flex items-start gap-1.5 border-t border-slate-200 px-1 pt-2 text-xs leading-relaxed text-slate-500 dark:border-slate-700 dark:text-slate-400">
                                <x-nexus.glyph name="info" class="mt-0.5 h-3.5 w-3.5" />
                                <p>{{ implode(' ', $hints) }}</p>
                            </div>
                        @endif

                        @if ($model)
                            @if (in_array($model['model'], [$sm::TABLE_DESCRIPTION, $sm::TEXT], true) && ! $isRegionalMeetings)
                                <div class="space-y-2 border-t border-slate-200 px-1 pt-2.5 dark:border-slate-700" data-tour="baptism-section-description">
                                    <p class="flex items-center gap-1 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                        <x-nexus.glyph name="table-text" class="h-3.5 w-3.5" />
                                        {{ __('Descrição da secção') }}
                                    </p>
                                    @if ($editingDescriptionKey === $section)
                                        <form wire:submit="saveSectionDescription" class="space-y-2">
                                            <p id="section-description-label-{{ $section }}" class="sr-only">{{ __('Descrição da secção') }}</p>
                                            <div wire:key="section-description-editor-{{ $section }}">
                                                <x-ui.simple-editor model="sectionDescription" :value="$sectionDescription" :placeholder="__('Descrição da secção')" labelledby="section-description-label-{{ $section }}" body-class="min-h-24" />
                                            </div>
                                            @error('sectionDescription')
                                                <p class="text-sm text-red-600">{{ $message }}</p>
                                            @enderror
                                            <p id="section-description-help-{{ $section }}" class="text-sm text-slate-600 dark:text-slate-300">{{ __('Sai na linha abaixo do título no PDF e no Word. Deixe vazio para usar o texto do evento ou o padrão.') }}</p>
                                            <div class="flex flex-wrap gap-2">
                                                <button type="submit" class="{{ $buttonBase }} {{ $buttonOn }}">{{ __('Salvar descrição') }}</button>
                                                <button type="button" wire:click="cancelSectionDescription" class="{{ $buttonBase }} {{ $buttonOff }}">{{ __('Cancelar') }}</button>
                                            </div>
                                        </form>
                                    @elseif (count($audienceGroups) > 1)
                                        @include('livewire.secretaria.partials.baptism-list-audience-groups', ['groups' => $audienceGroups])
                                        <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ __('O público de cada reunião vem do evento na agenda. Um texto editado aqui vale para a secção inteira, sem grupos.') }}</p>
                                        <button type="button" wire:click="editSectionDescription('{{ $section }}')" class="{{ $buttonBase }} {{ $buttonOff }} gap-1.5">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4" /></svg>
                                            {{ __('Usar um texto só') }}
                                        </button>
                                    @else
                                        @php $sectionDescriptionText = \App\Services\BaptismListSectionModels::description($report, $section, $items); @endphp
                                        @if ($sectionDescriptionText)
                                            <div class="text-sm leading-relaxed text-slate-700 dark:text-slate-200 [&_b]:font-bold [&_em]:italic [&_i]:italic [&_ol]:list-decimal [&_ol]:pl-5 [&_strong]:font-bold [&_u]:underline [&_ul]:my-1 [&_ul]:list-disc [&_ul]:pl-5">{!! \App\Support\SimpleRichText::toHtml($sectionDescriptionText) !!}</div>
                                        @else
                                            <p class="text-sm leading-relaxed text-slate-700 dark:text-slate-200">{{ __('Sem descrição: a linha não aparece.') }}</p>
                                        @endif
                                        <button type="button" wire:click="editSectionDescription('{{ $section }}')" class="{{ $buttonBase }} {{ $buttonOff }} gap-1.5">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4" /></svg>
                                            {{ __('Editar descrição') }}
                                        </button>
                                    @endif
                                </div>
                            @endif
                        @endif
                        </div>
                    @endif
                </div>

                @if (count($audienceGroups) > 1 && ! $canMaintain)
                    <div class="mb-3">
                        @include('livewire.secretaria.partials.baptism-list-audience-groups', ['groups' => $audienceGroups])
                    </div>
                @elseif ($audienceIntro && ! $canMaintain)
                    <div class="mb-3 text-sm leading-relaxed text-slate-600 dark:text-slate-300 [&_b]:font-bold [&_em]:italic [&_i]:italic [&_ol]:list-decimal [&_ol]:pl-5 [&_strong]:font-bold [&_u]:underline [&_ul]:my-1 [&_ul]:list-disc [&_ul]:pl-5">{!! \App\Support\SimpleRichText::toHtml($audienceIntro) !!}</div>
                @endif

                @if ($items->isEmpty())
                    <x-nexus.empty-state
                        title="{{ $isTextSection ? __('Nenhum registo nesta secção') : __('Nenhum item neste período') }}"
                        description="{{ $isTextSection ? __('Os avisos permanentes e com vigência entram só depois de Gerar / atualizar. Cadastre-os em Secretaria → Boletim (Avisos).') : __('Amplie as datas em Período da secção e clique em Aplicar período.') }}"
                    />
                @elseif ($isRegionalMeetings)
                    @php
                        $byType = $items->groupBy('section_key');
                        $listItems = $byType->get('reunioes');
                    @endphp
                    <div class="space-y-4">
                        @if ($listItems && $listItems->isNotEmpty())
                            @foreach ($listItems as $item)
                                @php $p = $item->payload ?: []; @endphp
                                <div class="min-w-0 overflow-hidden rounded-lg border border-slate-300 dark:border-slate-700">
                                    <h3 class="border-b border-black/20 bg-[#B3DDF2] px-3 py-2 text-center text-sm font-bold leading-snug text-balance text-black">{{ $p['title'] ?? 'Reunião' }}</h3>
                                    <div class="space-y-3 p-3 md:hidden">
                                        @include('livewire.secretaria.partials.baptism-list-item', [
                                            'item' => $item,
                                            'section' => $section,
                                            'introListSections' => $introListSections,
                                            'rich' => true,
                                            'variant' => 'card',
                                        ])
                                    </div>
                                    <ul class="hidden divide-y divide-slate-200 bg-white md:block dark:divide-slate-800 dark:bg-slate-950">
                                        @include('livewire.secretaria.partials.baptism-list-item', [
                                            'item' => $item,
                                            'section' => $section,
                                            'introListSections' => $introListSections,
                                            'rich' => true,
                                            'variant' => 'row',
                                        ])
                                    </ul>
                                </div>
                            @endforeach
                        @endif
                        @foreach (\App\Services\BaptismListReportBuilder::NARRATIVE_MEETING_SECTIONS as $typeKey)
                            @php $typeItems = $byType->get($typeKey); @endphp
                            @continue(! $typeItems || $typeItems->isEmpty())
                            @php
                                $typeTitle = $sectionTitles[$typeKey] ?? $typeKey;
                                if ($typeKey === 'obra-piedade' && $regionalName) {
                                    $typeTitle = 'Reunião de Ensinamentos da Obra da Piedade na Regional '.$regionalName;
                                }
                            @endphp
                            <div class="min-w-0 overflow-hidden rounded-lg border border-slate-300 dark:border-slate-700">
                                <h3 class="border-b border-black/20 bg-[#B3DDF2] px-3 py-2 text-center text-sm font-bold leading-snug text-balance text-black">{{ $typeTitle }}</h3>
                                <div class="space-y-3 p-3 md:hidden">
                                    @foreach ($typeItems as $item)
                                        @include('livewire.secretaria.partials.baptism-list-item', [
                                            'item' => $item,
                                            'section' => $typeKey,
                                            'introListSections' => $introListSections,
                                            'rich' => true,
                                            'variant' => 'card',
                                        ])
                                    @endforeach
                                </div>
                                <ul class="hidden divide-y divide-slate-200 bg-white md:block dark:divide-slate-800 dark:bg-slate-950">
                                    @foreach ($typeItems as $item)
                                        @include('livewire.secretaria.partials.baptism-list-item', [
                                            'item' => $item,
                                            'section' => $typeKey,
                                            'introListSections' => $introListSections,
                                            'rich' => true,
                                            'variant' => 'row',
                                        ])
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                @else
                    @php
                        $firstMonthNum = null;
                        $firstDate = $items->first()?->payload['date'] ?? null;
                        if (is_string($firstDate) && preg_match('#^\d{1,2}/(\d{1,2})#', $firstDate, $fm)) {
                            $firstMonthNum = (int) $fm[1];
                        }
                    @endphp
                    <div class="space-y-3 md:hidden">
                        @foreach ($items as $item)
                            @php
                                $p = $item->payload ?? [];
                                $rowMonth = null;
                                if (!empty($p['date']) && preg_match('#^\d{1,2}/(\d{1,2})#', (string) $p['date'], $rm)) {
                                    $rowMonth = (int) $rm[1];
                                }
                                $altMonth = $firstMonthNum && $rowMonth && $rowMonth !== $firstMonthNum;
                            @endphp
                            @include('livewire.secretaria.partials.baptism-list-item', [
                                'item' => $item,
                                'section' => $section,
                                'introListSections' => $introListSections,
                                'altMonth' => $altMonth,
                                'variant' => 'card',
                            ])
                        @endforeach
                    </div>
                    <ul class="hidden overflow-hidden rounded-xl border border-slate-300 md:block dark:border-slate-700">
                        @foreach ($items as $item)
                            @php
                                $p = $item->payload ?? [];
                                $rowMonth = null;
                                if (!empty($p['date']) && preg_match('#^\d{1,2}/(\d{1,2})#', (string) $p['date'], $rm)) {
                                    $rowMonth = (int) $rm[1];
                                }
                                $altMonth = $firstMonthNum && $rowMonth && $rowMonth !== $firstMonthNum;
                            @endphp
                            @include('livewire.secretaria.partials.baptism-list-item', [
                                'item' => $item,
                                'section' => $section,
                                'introListSections' => $introListSections,
                                'altMonth' => $altMonth,
                                'variant' => 'row',
                            ])
                        @endforeach
                    </ul>
                @endif
                @if ($section === 'coletas-especiais')
                    <div class="mt-4 border-t border-slate-200 pt-4 dark:border-slate-800">
                        @include('livewire.secretaria.partials.baptism-list-closing-note')
                    </div>
                @endif
                @endif
                </div>
            </section>
        @endforeach
        </div>
        </div>
        @if ($sheetHtml)
            <aside class="hidden self-stretch xl:block" data-tour="baptism-side-preview" aria-label="{{ __('Pré-visualização do PDF / Word') }}">
                @include('livewire.secretaria.partials.baptism-list-sheet', ['closable' => true, 'sheetWrapper' => 'sticky top-20'])
            </aside>
        @endif
        </div>
    @elseif ($regional)
        <x-nexus.empty-state
            title="{{ __('Nenhuma lista gerada') }}"
            description="{{ __('Escolha a data da lista e clique em Gerar / atualizar.') }}"
        />
    @endif
</div>
