@php
    $canDeleteRevisions = $revisions->isNotEmpty() && auth()->user()->can('delete', $revisions->first());
    $trashIcon = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4h6v3"/></svg>';
@endphp
<section aria-labelledby="revisions-heading" data-tour="baptism-revisions" class="rounded-xl border border-slate-200 dark:border-slate-800">
    <div class="border-b border-slate-200 px-4 py-3 dark:border-slate-800">
        <h2 id="revisions-heading" class="text-sm font-semibold text-slate-900 dark:text-slate-100">Versões da lista</h2>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Cada revisão guarda a emissão da regional. Abra uma para voltar à listagem.</p>
    </div>
    @if ($revisions->isEmpty())
        <div class="p-4">
            <x-nexus.empty-state title="Nenhuma versão" description="Gere a lista para criar a revisão R00." />
        </div>
    @else
        <ul class="divide-y divide-slate-200 dark:divide-slate-800">
            @foreach ($revisions as $revision)
                @php
                    $statusLabel = match ($revision->status) {
                        'ready' => 'Validada',
                        'archived' => 'Arquivada',
                        default => ((int) ($revision->checks_count ?? 0) > 0) ? 'Em conferência' : 'Rascunho',
                    };
                    $revisionLabel = $revision->issue_date->format('d/m/Y').' · R'.sprintf('%02d', $revision->revision);
                    $deleteTarget = [
                        'id' => $revision->id,
                        'label' => $revisionLabel,
                        'validated' => $revision->status === \App\Models\BaptismListReport::STATUS_READY,
                    ];
                @endphp
                <li class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                            {{ $revisionLabel }}
                            @if ((int) $revision->id === (int) ($report?->id))
                                <span class="ml-2 text-xs font-semibold text-primary-700 dark:text-primary-300">Aberta</span>
                            @endif
                        </p>
                        <p class="text-sm text-slate-600 dark:text-slate-300">{{ $statusLabel }}@if ($revision->generated_at) · {{ $revision->generated_at->timezone(\App\Services\BaptismListDocumentBlocks::DISPLAY_TIMEZONE)->format('d/m/Y H:i') }} @endif</p>
                    </div>
                    <div class="flex flex-col gap-2 sm:flex-row" data-tour="baptism-revision-actions">
                        <button type="button" wire:click="selectRevision({{ $revision->id }})" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-800 dark:border-slate-800 dark:text-slate-100">Abrir listagem</button>
                        @if ($canDeleteRevisions)
                            <button
                                type="button"
                                x-data
                                x-on:click="$dispatch('baptism-delete-target', @js($deleteTarget)); $dispatch('open-modal', 'baptism-delete')"
                                aria-label="Excluir a lista {{ $revision->issue_date->format('d/m/Y') }} R{{ sprintf('%02d', $revision->revision) }}"
                                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-rose-200 px-4 text-sm font-semibold text-rose-800 hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-rose-900 dark:text-rose-200"
                            >{!! $trashIcon !!} Excluir</button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>

@if ($canDeleteLists && $deletedRevisions->isNotEmpty())
    <section aria-labelledby="deleted-revisions-heading" data-tour="baptism-deleted" class="mt-4 rounded-xl border border-dashed border-slate-300 dark:border-slate-700">
        <div class="border-b border-slate-200 px-4 py-3 dark:border-slate-800">
            <h2 id="deleted-revisions-heading" class="text-sm font-semibold text-slate-900 dark:text-slate-100">Listas excluídas</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Só quem pode excluir listas vê esta área. Restaurar devolve a revisão às versões como estava.</p>
        </div>
        <ul class="divide-y divide-slate-200 dark:divide-slate-800">
            @foreach ($deletedRevisions as $deleted)
                @php
                    $deletedLabel = $deleted->issue_date->format('d/m/Y').' · R'.sprintf('%02d', $deleted->revision);
                @endphp
                <li wire:key="deleted-revision-{{ $deleted->id }}" class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $deletedLabel }}</p>
                        <p class="text-sm text-slate-600 dark:text-slate-300">
                            Excluída{{ $deleted->deleter ? ' por '.$deleted->deleter->name : '' }} · {{ $deleted->deleted_at->timezone(\App\Services\BaptismListDocumentBlocks::DISPLAY_TIMEZONE)->format('d/m/Y H:i') }}
                        </p>
                        @if ($deleted->deletion_reason)
                            <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">Motivo: {{ $deleted->deletion_reason }}</p>
                        @endif
                    </div>
                    <button
                        type="button"
                        x-data
                        x-on:click="$dispatch('baptism-restore-target', @js(['id' => $deleted->id, 'label' => $deletedLabel])); $dispatch('open-modal', 'baptism-restore')"
                        class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-800 dark:text-primary-300"
                    >Restaurar</button>
                </li>
            @endforeach
        </ul>
    </section>
@endif
