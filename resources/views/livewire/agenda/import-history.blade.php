<div class="space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-50">Histórico de importações</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Cada planilha enviada nesta regional, com quem enviou, quem confirmou e o que mudou na agenda.</p>
        </div>
        @can('create', \App\Models\ImportBatch::class)
            <a href="{{ route('agenda.imports.create') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-primary-700">Importar planilha</a>
        @endcan
    </header>

    @if (! $activeRegionalId)
        <x-nexus.alert tone="warning">Selecione uma regional no topo para ver as importações.</x-nexus.alert>
    @endif

    <div class="w-full sm:w-56">
        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Situação</label>
        <div class="mt-1">
            <x-nexus.searchable-select wire:model.live="statusFilter" placeholder="Todas" search-placeholder="Buscar…" :options="[
                ['value' => '', 'label' => 'Todas'],
                ['value' => 'running', 'label' => 'Em andamento'],
                ['value' => 'review', 'label' => 'Aguardando revisão'],
                ['value' => 'completed', 'label' => 'Concluídas'],
                ['value' => 'failed', 'label' => 'Falharam'],
                ['value' => 'cancelled', 'label' => 'Canceladas'],
            ]" />
        </div>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <ul class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse ($batches as $batch)
                <li wire:key="import-batch-{{ $batch->id }}">
                    <a href="{{ route('agenda.imports.show', $batch) }}" wire:navigate class="grid gap-2 px-4 py-4 transition hover:bg-slate-50 sm:px-5 md:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,1.3fr)_auto] md:items-center dark:hover:bg-slate-800/50">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $batch->original_name }}</p>
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $batch->administration?->name ?? 'Regional' }}</p>
                        </div>
                        <div class="import-figures text-sm text-slate-700 dark:text-slate-200">
                            {{ $batch->created_at->format('d/m/Y H:i') }}
                            <span class="block text-xs text-slate-500 dark:text-slate-400">por {{ $batch->user?->name }}</span>
                        </div>
                        <div class="import-figures text-sm text-slate-600 dark:text-slate-300">
                            @if ($batch->status === 'completed')
                                {{ $batch->created_count }} criados · {{ $batch->updated_count }} substituídos · {{ $batch->skipped_count }} ignorados
                            @elseif ($batch->total_rows > 0)
                                {{ $batch->total_rows }} linhas · {{ $batch->conflict_rows }} conflitos · {{ $batch->invalid_rows }} com erro
                            @else
                                —
                            @endif
                        </div>
                        <div class="flex items-center gap-3 md:justify-end">
                            @if ($batch->isProcessing())
                                <span class="import-figures text-xs font-semibold text-primary-700 dark:text-primary-300">{{ $batch->progress }}%</span>
                            @endif
                            <x-nexus.chip :tone="$batch->statusTone()">{{ $batch->statusLabel() }}</x-nexus.chip>
                        </div>
                    </a>
                </li>
            @empty
                <li>
                    <x-nexus.empty-state
                        title="Nenhuma importação ainda"
                        description="{{ $statusFilter !== '' ? 'Nada com essa situação.' : 'Envie a primeira planilha de eventos desta regional.' }}"
                        :href="auth()->user()->can('create', \App\Models\ImportBatch::class) && $statusFilter === '' ? route('agenda.imports.create') : null"
                        action-label="Importar planilha"
                    />
                </li>
            @endforelse
        </ul>
        @if ($batches->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">{{ $batches->links() }}</div>
        @endif
    </section>
</div>
