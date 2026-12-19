<div class="min-w-0 space-y-6">
    <header class="flex flex-col gap-4">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
            <div class="min-w-0 max-w-[68ch] space-y-1">
                <h1 class="text-balance text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">{{ __('Lista de Batismos e Diversos') }}</h1>
                <p class="text-sm leading-6 text-slate-600 dark:text-slate-300">
                    {{ __('Contexto:') }}
                    <span class="font-semibold text-slate-900 dark:text-slate-100">{{ $regional?->name ?? __('nenhuma regional selecionada') }}</span>
                </p>
            </div>
            <div role="tablist" aria-label="{{ __('Modos da lista') }}" class="grid grid-cols-3 gap-2 lg:flex lg:flex-wrap lg:justify-end">
                @foreach (['listagem' => __('Listagem'), 'visualizacao' => __('Visualização'), 'versoes' => __('Versões')] as $key => $label)
                    <button
                        type="button"
                        role="tab"
                        wire:click="setScreen('{{ $key }}')"
                        aria-selected="{{ $screen === $key ? 'true' : 'false' }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl px-3 py-2 text-center text-sm font-semibold leading-snug focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 {{ $screen === $key ? 'bg-primary-600 text-white' : 'border border-slate-200 bg-white text-slate-800 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100' }}"
                    >{{ $label }}</button>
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
                    <label for="baptism-issue-date" class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
                        {{ __('Data da lista') }}
                        <input
                            id="baptism-issue-date"
                            type="date"
                            wire:model.live="issue_date"
                            class="mt-1 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm tabular-nums text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-600 dark:bg-slate-950 dark:text-slate-100"
                        />
                    </label>
                    <div class="flex items-end">
                        @if ($report)
                            <button
                                type="button"
                                x-data
                                x-on:click="$dispatch('open-modal', 'baptism-regenerate')"
                                @disabled(! $regional)
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-not-allowed disabled:opacity-50"
                            >{{ __('Gerar / atualizar') }}</button>
                        @else
                            <button
                                type="button"
                                wire:click="generate"
                                wire:loading.attr="disabled"
                                wire:target="generate"
                                @disabled(! $regional)
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <span wire:loading.remove wire:target="generate">{{ __('Gerar / atualizar') }}</span>
                                <span wire:loading wire:target="generate">{{ __('A gerar…') }}</span>
                            </button>
                        @endif
                    </div>
                </div>

                <div
                    class="w-full lg:w-auto"
                    x-data="{ openActions: false }"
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
                        @if ($report)
                            <button type="button" x-data x-on:click="$dispatch('open-modal', 'baptism-new-revision')" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700">{{ __('Nova revisão Rn') }}</button>
                            <button type="button" x-data x-on:click="$dispatch('open-modal', 'baptism-reset-periods')" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700">{{ __('Restaurar períodos') }}</button>
                            <a href="{{ route('secretaria.baptism-list.pdf', $report) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700">{{ __('Baixar PDF') }}</a>
                            <a href="{{ route('secretaria.baptism-list.pdf', [$report, 'modelo' => 'destaque']) }}" target="_blank" rel="noopener" title="{{ __('Mesmo conteúdo com visual novo, para partilhar no WhatsApp ou ler no telemóvel') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700">{{ __('Baixar PDF Destaque') }}</a>
                            <a href="{{ route('secretaria.baptism-list.docx', $report) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700">{{ __('Baixar Word') }}</a>
                        @else
                            <button type="button" wire:click="generateNewRevision" wire:loading.attr="disabled" @disabled(! $regional) class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold disabled:opacity-50 dark:border-slate-700">{{ __('Nova revisão Rn') }}</button>
                            <button type="button" wire:click="resetSectionFilters" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold dark:border-slate-700">{{ __('Restaurar períodos') }}</button>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        @if ($report)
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

    @if ($pendingItems->isNotEmpty() && $screen !== 'versoes')
        <section aria-labelledby="pending-baptism-heading" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 dark:border-amber-900 dark:bg-amber-950/40">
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
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-slate-600 dark:text-slate-300">
                {{ __('Emissão') }} {{ $report->issue_date->format('d/m/Y') }} · R{{ sprintf('%02d', $report->revision) }} · {{ $hiddenCount }} {{ __('item(ns) oculto(s)') }}
            </p>
            <button type="button" wire:click="hideBras" class="inline-flex min-h-11 items-center justify-center rounded-xl px-3 text-sm font-semibold text-primary-700 underline underline-offset-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-primary-300">{{ __('Ocultar todos Brás') }}</button>
        </div>

        <div class="space-y-5">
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
                $audienceIntro = $first?->payload['audience_intro']
                    ?? \App\Services\BaptismListReportBuilder::DEFAULT_AUDIENCE_INTROS[$section]
                    ?? null;
                $sectionHidden = $block['hidden'];
                $hideAction = $isRegionalMeetings ? 'hideRegionalMeetings' : "hideSection('{$section}')";
                $showAction = $isRegionalMeetings ? 'showRegionalMeetings' : "showSection('{$section}')";
            @endphp

            <section wire:key="baptism-section-{{ $section }}" class="min-w-0 overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800">
                <div class="border-b border-black/10 px-4 py-3 text-center dark:border-slate-700 {{ $sectionHidden ? 'bg-slate-100 dark:bg-slate-900' : 'bg-[#B3DDF2]' }}">
                    <h2 class="text-balance text-sm font-bold leading-snug {{ $sectionHidden ? 'text-slate-600 dark:text-slate-300' : 'text-black' }}">{{ $sectionTitle }}</h2>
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
                        <button type="button" wire:click="{{ $showAction }}" class="inline-flex min-h-11 shrink-0 items-center justify-center whitespace-nowrap rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700 dark:bg-slate-900">{{ __('Mostrar secção') }}</button>
                    </div>
                @else
                <div class="mb-4 space-y-3" @if ($filter) x-data="{ filtersOpen: false }" @endif>
                    @if (in_array($section, $longSections, true))
                        <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ __('Janela padrão longa (~2,5 / 3 meses)') }}</p>
                    @elseif ($filter)
                        <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ __('Janela padrão: até fim do mês seguinte ao início da lista') }}</p>
                    @endif

                    @if ($filter)
                        <button
                            type="button"
                            class="inline-flex min-h-11 w-full items-center justify-between rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-800 sm:hidden dark:border-slate-700 dark:text-slate-100"
                            @click="filtersOpen = !filtersOpen"
                            :aria-expanded="filtersOpen"
                        >
                            {{ __('Período da secção') }}
                            <svg class="h-4 w-4 transition" :class="{ 'rotate-180': filtersOpen }" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 9l6 6 6-6" /></svg>
                        </button>

                        <div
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

                    <div class="flex flex-col gap-2 sm:flex-row">
                        <button type="button" wire:click="{{ $hideAction }}" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl border border-slate-200 px-3 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700">{{ __('Ocultar secção') }}</button>
                        @if ($items->contains(fn ($item) => ! $item->is_visible))
                            <button type="button" wire:click="{{ $showAction }}" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl border border-slate-200 px-3 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700">{{ __('Mostrar todos') }}</button>
                        @endif
                    </div>

                    @if ($canMaintain && $items->isNotEmpty())
                        @php $breakMode = $pageBreaks[$section] ?? 'auto'; @endphp
                        <div role="group" aria-labelledby="page-break-{{ $section }}" class="space-y-1">
                            <p id="page-break-{{ $section }}" class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Quebra no PDF antes desta secção') }}</p>
                            <div class="grid grid-cols-3 gap-2">
                                @foreach (['auto' => __('Automática'), 'column' => __('Nova coluna'), 'page' => __('Nova página')] as $mode => $label)
                                    <button
                                        type="button"
                                        wire:click="setPageBreak('{{ $section }}', '{{ $mode }}')"
                                        aria-pressed="{{ $breakMode === $mode ? 'true' : 'false' }}"
                                        class="inline-flex min-h-11 items-center justify-center rounded-xl px-3 py-2 text-center text-sm font-semibold leading-snug focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 {{ $breakMode === $mode ? 'bg-primary-600 text-white' : 'border border-slate-200 bg-white text-slate-800 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100' }}"
                                    >{{ $label }}</button>
                                @endforeach
                            </div>
                            @if ($breakMode === 'column')
                                <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ __('Se a secção já estiver na coluna da direita, passa para a página seguinte.') }}</p>
                            @endif
                        </div>

                        @if (in_array($section, $groupableSections, true))
                            @php $layoutMode = in_array($section, $groupedSections, true) ? 'agrupado' : 'padrao'; @endphp
                            <div role="group" aria-labelledby="layout-{{ $section }}" class="space-y-1">
                                <p id="layout-{{ $section }}" class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Modelo no PDF e no Word') }}</p>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach (['padrao' => __('Por secção'), 'agrupado' => __('Agrupado')] as $mode => $label)
                                        <button
                                            type="button"
                                            wire:click="setLayout('{{ $section }}', '{{ $mode }}')"
                                            aria-pressed="{{ $layoutMode === $mode ? 'true' : 'false' }}"
                                            class="inline-flex min-h-11 items-center justify-center rounded-xl px-3 py-2 text-center text-sm font-semibold leading-snug focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 {{ $layoutMode === $mode ? 'bg-primary-600 text-white' : 'border border-slate-200 bg-white text-slate-800 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100' }}"
                                        >{{ $label }}</button>
                                    @endforeach
                                </div>
                                <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                                    {{ $isRegionalMeetings
                                        ? __('Agrupado: eventos e reuniões regionais numa faixa só, com o título de cada um sublinhado.')
                                        : __('Agrupado: eventos na mesma data e horário ficam numa célula só.') }}
                                </p>
                            </div>
                        @endif
                    @endif
                </div>

                @if (in_array($section, $introListSections, true) && $audienceIntro)
                    <p class="mb-3 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $audienceIntro }}</p>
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
                @endif
                </div>
            </section>
        @endforeach
        </div>
    @elseif ($regional)
        <x-nexus.empty-state
            title="{{ __('Nenhuma lista gerada') }}"
            description="{{ __('Escolha a data da lista e clique em Gerar / atualizar.') }}"
        />
    @endif
</div>
