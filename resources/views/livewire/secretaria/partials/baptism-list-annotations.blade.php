@php
    $pinIcon = '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linejoin="round" d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0113 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.2" stroke-width="2"/></svg>';
    $doneIcon = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
    $reopenIcon = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 109-9"/><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3 4v5h5"/></svg>';
    $allAnnotations = $annotationGroups->flatMap(fn ($g) => $g['items']);
@endphp

@if ($report && $annotationGroups->isNotEmpty())
    <section id="ajustes-apontados" data-tour="baptism-annotations" aria-labelledby="annotations-heading" class="scroll-mt-24 rounded-xl border border-slate-200 bg-white px-4 py-4 dark:border-slate-800 dark:bg-slate-950">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex min-w-0 items-start gap-3">
                <span class="mt-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-200">{!! $pinIcon !!}</span>
                <div class="min-w-0">
                    <h2 id="annotations-heading" class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Ajustes apontados no link de revisão') }}</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ __('O número de cada ajuste é o mesmo do ponto marcado na folha (aba Visualização). Passe o mouse no ponto para ler o texto.') }}</p>
                </div>
            </div>
            <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">{{ $openAnnotationCount }} {{ __('em aberto') }} · {{ $allAnnotations->count() - $openAnnotationCount }} {{ __('resolvido(s)') }}</p>
        </div>

        @foreach ($annotationGroups as $group)
            @if ($annotationGroups->count() > 1 || $group['report_id'] !== $report->id)
                <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                    {{ $group['revision'] }}{{ $group['report_id'] === $report->id ? ' · '.__('revisão aberta') : '' }}
                </p>
            @endif
            <ol class="mt-2 divide-y divide-slate-200 dark:divide-slate-800">
                @foreach ($group['items'] as $note)
                    <li wire:key="annotation-{{ $note['id'] }}" class="flex items-start gap-3 py-3">
                        <span @class([
                            'inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold tabular-nums text-white',
                            'bg-rose-600' => ! $note['resolved'],
                            'bg-emerald-600' => $note['resolved'],
                        ])>{{ $note['number'] }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Pág.') }} {{ $note['page'] + 1 }}@if ($note['section_title']) · {{ $note['section_title'] }}@endif</p>
                            <p @class(['whitespace-pre-line break-words text-sm', 'text-slate-900 dark:text-slate-100' => ! $note['resolved'], 'text-slate-500 line-through dark:text-slate-400' => $note['resolved']])>{{ $note['body'] }}</p>
                            <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">
                                {{ $note['author'] }} · {{ $note['at'] }}
                                @if ($note['resolved'])
                                    · <span class="font-semibold text-emerald-700 dark:text-emerald-300">{{ __('resolvido') }}{{ $note['resolver'] ? ' '.__('por').' '.$note['resolver'] : '' }}</span>
                                @endif
                            </p>
                        </div>
                        @if ($canResolveAnnotations)
                            <button
                                type="button"
                                wire:click="setAnnotationResolved({{ $note['id'] }}, {{ $note['resolved'] ? 'false' : 'true' }})"
                                wire:loading.attr="disabled"
                                wire:target="setAnnotationResolved"
                                @class([
                                    'inline-flex min-h-11 shrink-0 items-center justify-center gap-1.5 rounded-xl px-3 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50',
                                    'border border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200' => ! $note['resolved'],
                                    'border border-slate-200 bg-white text-slate-700 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200' => $note['resolved'],
                                ])
                            >
                                {!! $note['resolved'] ? $reopenIcon : $doneIcon !!}
                                {{ $note['resolved'] ? __('Reabrir') : __('Resolvido') }}
                            </button>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endforeach
    </section>
@endif
