@php
    $visible = $report->items->where('is_visible', true);
    $titles = \App\Services\BaptismListReportBuilder::SECTION_TITLES;
    $regionalName = \App\Services\BaptismListReportBuilder::regionalDisplayName(
        $regional?->name ?? $report->regional?->name
    );
@endphp
<section aria-labelledby="preview-heading" class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950">
    <h2 id="preview-heading" class="text-center text-sm font-semibold text-slate-900 dark:text-slate-100">Visualização da lista</h2>
    <p class="mt-1 text-center text-sm text-slate-600 dark:text-slate-300">
        R{{ sprintf('%02d', $report->revision) }} · só o que está visível. O PDF usa este mesmo recorte.
    </p>
    @if ($visible->isEmpty())
        <div class="mt-4">
            <x-nexus.empty-state title="Nada visível" description="Volte à listagem e mostre os itens que devem sair no boletim." />
        </div>
    @else
        <div class="mt-4 space-y-4">
            @foreach ($visible->groupBy('section_key') as $section => $items)
                <div>
                    @php
                        $sectionTitle = $section === 'reunioes'
                            ? ('Reuniões Regionais'.($regionalName ? ' - '.$regionalName : ''))
                            : ($titles[$section] ?? $section);
                    @endphp
                    <h3 class="bg-[#B3DDF2] px-2 py-1 text-center text-xs font-bold text-black">{{ $sectionTitle }}</h3>
                    <ul class="divide-y divide-slate-200 border border-t-0 border-slate-300 dark:divide-slate-700 dark:border-slate-700">
                        @foreach ($items as $item)
                            @php
                                $p = $item->payload ?: [];
                            @endphp
                            <li class="px-3 py-2.5 text-sm leading-relaxed text-slate-900 dark:text-slate-100">
                                @if (($p['status'] ?? null) === 'pending_approval')
                                    <span class="mr-1 font-semibold text-amber-800">Para aprovar</span>
                                @endif
                                @php
                                    $isNarrative = in_array($section, \App\Services\BaptismListReportBuilder::NARRATIVE_MEETING_SECTIONS, true);
                                @endphp
                                @if ($section === 'reunioes')
                                    <span class="font-medium">{{ $p['title'] ?? '' }}</span>
                                    @if (! empty($p['description']))
                                        <span class="mt-0.5 block [&_b]:font-bold [&_strong]:font-bold">{!! \App\Support\SimpleRichText::toHtml($p['description']) !!}</span>
                                    @endif
                                @elseif ($isNarrative)
                                    <span class="[&_b]:font-bold [&_strong]:font-bold">{!! \App\Support\SimpleRichText::toHtml($p['description'] ?? $p['title'] ?? '') !!}</span>
                                @elseif (! empty($p['date']))
                                    <span class="font-medium">{{ $p['date'] }} {{ $p['weekday'] ?? '' }} {{ $p['time'] ?? '' }}</span>
                                    · {{ \App\Services\BaptismListReportBuilder::withoutRepeatedCity($p['location_label'] ?? $p['title'] ?? '') }}
                                    @include('reports.baptism-list.libras-icon', ['show' => ! empty($p['has_libras'])])
                                @else
                                    <span class="font-medium">{{ $p['title'] ?? '' }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    @endif

    <div class="mt-4 border-t border-slate-200 pt-4 dark:border-slate-800">
        <p class="text-sm font-semibold text-slate-800 dark:text-slate-100" id="closing-note-label">{{ __('Texto da coleta única (fim do boletim)') }}</p>
        @if ($editingClosingNote && ($canMaintain ?? false))
            <form wire:submit="saveClosingNote" class="mt-2 space-y-2">
                <textarea id="closing-note" wire:model="closingNote" rows="3" maxlength="{{ \App\Services\BaptismListClosingNote::MAX_LENGTH }}" aria-labelledby="closing-note-label" @error('closingNote') aria-invalid="true" aria-describedby="closing-note-error" @enderror class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950"></textarea>
                @error('closingNote')
                    <p id="closing-note-error" class="text-sm text-red-600">{{ $message }}</p>
                @enderror
                <p class="text-sm text-slate-600 dark:text-slate-300">{{ __('Vale só para esta lista e passa para as próximas revisões. Sai no PDF, no PDF Destaque e no Word. Deixe vazio para usar o texto padrão, que começa por «Nas demais datas» só quando há coleta especial na lista.') }}</p>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">{{ __('Salvar texto') }}</button>
                    <button type="button" wire:click="cancelClosingNote" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700">{{ __('Cancelar') }}</button>
                    @if ($closingNoteCustom)
                        <button type="button" wire:click="restoreClosingNote" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700">{{ __('Voltar ao texto padrão') }}</button>
                    @endif
                </div>
            </form>
        @else
            <p class="mt-1 text-sm leading-relaxed text-slate-900 dark:text-slate-100">{{ $closingNoteText }}</p>
            @if ($canMaintain ?? false)
                <button type="button" wire:click="editClosingNote" class="mt-2 inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700">{{ __('Editar texto') }}</button>
            @endif
        @endif
    </div>
</section>
