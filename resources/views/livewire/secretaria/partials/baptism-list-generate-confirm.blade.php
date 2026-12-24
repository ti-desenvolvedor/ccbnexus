@php
    $closeIcon = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>';
    $refreshIcon = '<svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M20 12a8 8 0 00-13.7-5.6L4 8"/><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M4 4v4h4"/><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M4 12a8 8 0 0013.7 5.6L20 16"/><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M20 20v-4h-4"/></svg>';
    $restoreIcon = '<svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 109-9"/><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3 4v5h5"/></svg>';
    $calendarIcon = '<svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2" stroke-width="2"/><path stroke-width="2" stroke-linecap="round" d="M8 3.5v4M16 3.5v4M4 10h16"/></svg>';
    $revisionIcon = '<svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M7 3h8l5 5v13H7z"/><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M15 3v5h5"/><path stroke-width="2" stroke-linecap="round" d="M12 12v5M9.5 14.5h5"/></svg>';

    $target = $generateTarget ?? null;
    $targetRevision = $target ? sprintf('%02d', (int) $target->revision) : null;
    $nextRevision = sprintf('%02d', (int) ($nextRevisionNumber ?? 0));
    $targetChecks = (int) ($target->checks_count ?? 0);
    $targetReady = $target && $target->status === \App\Models\BaptismListReport::STATUS_READY;
    $targetIsOpen = $target && $report && (int) $target->id === (int) $report->id;
    $lossNote = trim(implode(' ', array_filter([
        $targetChecks > 0
            ? trans_choice('{1} A verificação feita é apagada.|[2,*] As :count verificações feitas são apagadas.', $targetChecks, ['count' => $targetChecks])
            : null,
        $targetReady ? __('A aprovação da publicação é retirada e a lista volta a rascunho.') : null,
    ])));
    $notOpenNote = $target && ! $targetIsOpen
        ? __('Esta não é a revisão aberta agora: a lista de :date muda, não a que está na tela.', ['date' => $issueDateLabel])
        : null;
    $newListNote = __('Ainda não há lista em :date. É criada a revisão R:rev; as listas de outras datas não mudam.', ['date' => $issueDateLabel, 'rev' => $nextRevision]);

    $btnCancel = 'inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100';
    $btnPrimary = 'inline-flex min-h-11 items-center justify-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500';
    $btnDanger = 'inline-flex min-h-11 items-center justify-center rounded-xl bg-rose-600 px-4 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500';
    $btnClose = 'inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-300 dark:hover:bg-slate-900';
    $headSafe = 'flex items-center justify-between gap-3 border-b border-slate-200 bg-emerald-50 px-4 py-4 dark:border-slate-800 dark:bg-emerald-950/40';
    $headRisk = 'flex items-center justify-between gap-3 border-b border-slate-200 bg-rose-50 px-4 py-4 dark:border-slate-800 dark:bg-rose-950/40';
    $iconSafe = 'inline-flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-100';
    $iconRisk = 'inline-flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-800 dark:bg-rose-950/40 dark:text-rose-200';
    $footer = 'flex flex-col gap-2 border-t border-slate-200 bg-slate-50 px-4 py-4 sm:flex-row sm:justify-end dark:border-slate-800 dark:bg-slate-900';
@endphp

<x-modal name="baptism-new-revision" focusable maxWidth="md">
    <div role="dialog" aria-modal="true" aria-labelledby="baptism-new-revision-title" class="bg-white dark:bg-slate-950">
        <header class="{{ $headSafe }}">
            <h2 id="baptism-new-revision-title" class="text-base font-semibold text-slate-900 dark:text-slate-100">
                {{ $target ? __('Criar a revisão R:rev de :date?', ['rev' => $nextRevision, 'date' => $issueDateLabel]) : __('Gerar a lista de :date?', ['date' => $issueDateLabel]) }}
            </h2>
            <button type="button" x-on:click="$dispatch('close')" aria-label="{{ __('Fechar') }}" class="{{ $btnClose }}">{!! $closeIcon !!}</button>
        </header>
        <div class="flex flex-col items-start gap-4 px-4 py-6 sm:flex-row sm:items-center">
            <span class="{{ $iconSafe }}">{!! $revisionIcon !!}</span>
            <p class="min-w-0 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                {{ $target ? __('A R:rev fica como está. A nova começa em rascunho, sem as verificações dela.', ['rev' => $targetRevision]) : $newListNote }}
            </p>
        </div>
        <footer class="{{ $footer }}">
            <button type="button" x-on:click="$dispatch('close')" class="{{ $btnCancel }}">{{ __('Cancelar') }}</button>
            <button type="button" wire:click="generateNewRevision" x-on:click="$dispatch('close')" class="{{ $btnPrimary }}">{{ $target ? __('Criar revisão') : __('Gerar lista') }}</button>
        </footer>
    </div>
</x-modal>

<x-modal name="baptism-regenerate" focusable maxWidth="md">
    <div role="dialog" aria-modal="true" aria-labelledby="baptism-regenerate-title" class="bg-white dark:bg-slate-950">
        <header class="{{ $target ? $headRisk : $headSafe }}">
            <h2 id="baptism-regenerate-title" class="text-base font-semibold text-slate-900 dark:text-slate-100">
                {{ $target ? __('Atualizar a R:rev de :date?', ['rev' => $targetRevision, 'date' => $issueDateLabel]) : __('Gerar a lista de :date?', ['date' => $issueDateLabel]) }}
            </h2>
            <button type="button" x-on:click="$dispatch('close')" aria-label="{{ __('Fechar') }}" class="{{ $btnClose }}">{!! $closeIcon !!}</button>
        </header>
        <div class="flex flex-col items-start gap-4 px-4 py-6 sm:flex-row sm:items-center">
            <span class="{{ $target ? $iconRisk : $iconSafe }}">{!! $target ? $refreshIcon : $revisionIcon !!}</span>
            <div class="min-w-0 space-y-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                @if ($target)
                    <p>{{ __('A lista é gerada de novo com os dados atuais da agenda e do boletim.') }} {{ $lossNote }}</p>
                    @if ($notOpenNote)
                        <p class="font-semibold text-rose-800 dark:text-rose-200">{{ $notOpenNote }}</p>
                    @endif
                    @if ($lossNote !== '')
                        <p>{{ __('Para guardar esta versão, use Nova revisão Rn.') }}</p>
                    @endif
                    <label for="baptism-refresh-periods" class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3 text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                        <input id="baptism-refresh-periods" type="checkbox" wire:model="refreshPeriods" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500 dark:border-slate-600" />
                        <span>
                            <span class="block font-semibold">{{ __('Atualizar também as datas de todas as secções') }}</span>
                            <span class="block text-xs text-slate-500 dark:text-slate-400">
                                {{ ($customPeriodCount ?? 0) > 0
                                    ? trans_choice('{1} Os períodos voltam ao padrão de :date. Há 1 secção com período mudado à mão.|[2,*] Os períodos voltam ao padrão de :date. Há :count secções com período mudado à mão.', $customPeriodCount, ['count' => $customPeriodCount, 'date' => $issueDateLabel])
                                    : __('Os períodos voltam ao padrão de :date. Hoje todos já estão no padrão.', ['date' => $issueDateLabel]) }}
                            </span>
                        </span>
                    </label>
                @else
                    <p>{{ $newListNote }}</p>
                @endif
            </div>
        </div>
        <footer class="{{ $footer }}">
            <button type="button" x-on:click="$dispatch('close')" class="{{ $btnCancel }}">{{ __('Cancelar') }}</button>
            <button type="button" wire:click="generate" x-on:click="$dispatch('close')" class="{{ $target ? $btnDanger : $btnPrimary }}">{{ $target ? __('Atualizar') : __('Gerar lista') }}</button>
        </footer>
    </div>
</x-modal>

<x-modal name="baptism-reset-periods" focusable maxWidth="md">
    <div role="dialog" aria-modal="true" aria-labelledby="baptism-reset-periods-title" class="bg-white dark:bg-slate-950">
        <header class="{{ $headRisk }}">
            <h2 id="baptism-reset-periods-title" class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Atualizar as datas de todas as secções?') }}</h2>
            <button type="button" x-on:click="$dispatch('close')" aria-label="{{ __('Fechar') }}" class="{{ $btnClose }}">{!! $closeIcon !!}</button>
        </header>
        <div class="flex flex-col items-start gap-4 px-4 py-6 sm:flex-row sm:items-center">
            <span class="{{ $iconRisk }}">{!! $restoreIcon !!}</span>
            <div class="min-w-0 space-y-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                @if ($target)
                    <p>{{ __('Os períodos de todas as secções voltam ao padrão de :date e a R:rev é gerada de novo com os dados atuais da agenda.', ['rev' => $targetRevision, 'date' => $issueDateLabel]) }} {{ $lossNote }}</p>
                    @if ($notOpenNote)
                        <p class="font-semibold text-rose-800 dark:text-rose-200">{{ $notOpenNote }}</p>
                    @endif
                @else
                    <p>{{ __('Os períodos de todas as secções voltam ao padrão.') }} {{ $newListNote }}</p>
                @endif
            </div>
        </div>
        <footer class="{{ $footer }}">
            <button type="button" x-on:click="$dispatch('close')" class="{{ $btnCancel }}">{{ __('Cancelar') }}</button>
            <button type="button" wire:click="resetSectionFilters" x-on:click="$dispatch('close')" class="{{ $btnDanger }}">{{ __('Atualizar datas') }}</button>
        </footer>
    </div>
</x-modal>

<x-modal name="baptism-apply-period" focusable maxWidth="md">
    <div role="dialog" aria-modal="true" aria-labelledby="baptism-apply-period-title" class="bg-white dark:bg-slate-950">
        <header class="{{ $headRisk }}">
            <h2 id="baptism-apply-period-title" class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Aplicar este período?') }}</h2>
            <button type="button" x-on:click="$dispatch('close')" aria-label="{{ __('Fechar') }}" class="{{ $btnClose }}">{!! $closeIcon !!}</button>
        </header>
        <div class="flex flex-col items-start gap-4 px-4 py-6 sm:flex-row sm:items-center">
            <span class="{{ $iconRisk }}">{!! $calendarIcon !!}</span>
            <div class="min-w-0 space-y-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                @if ($target)
                    <p>{{ __('A R:rev de :date é gerada de novo com estas datas.', ['rev' => $targetRevision, 'date' => $issueDateLabel]) }} {{ $lossNote }}</p>
                    @if ($notOpenNote)
                        <p class="font-semibold text-rose-800 dark:text-rose-200">{{ $notOpenNote }}</p>
                    @endif
                @else
                    <p>{{ $newListNote }}</p>
                @endif
            </div>
        </div>
        <footer class="{{ $footer }}">
            <button type="button" x-on:click="$dispatch('close')" class="{{ $btnCancel }}">{{ __('Cancelar') }}</button>
            <button type="button" wire:click="confirmApplySection" x-on:click="$dispatch('close')" class="{{ $btnDanger }}">{{ __('Aplicar') }}</button>
        </footer>
    </div>
</x-modal>
