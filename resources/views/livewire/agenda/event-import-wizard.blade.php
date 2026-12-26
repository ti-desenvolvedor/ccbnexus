<div class="space-y-6" data-tour="import-page" @if ($batch && $batch->isProcessing()) wire:poll.1500ms="tick" @endif>
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-50">Importar eventos</h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-600 dark:text-slate-300">
                Envie a planilha, acompanhe a leitura, revise cada linha e decida os conflitos. Nada entra na agenda antes da sua confirmação.
            </p>
            <x-nexus.screen-tour id="event-import" />
        </div>
        <div class="flex flex-wrap gap-2">
            @can('viewAny', \App\Models\ImportBatch::class)
                <a href="{{ route('agenda.imports.index') }}" wire:navigate data-tour="import-history" class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">Histórico</a>
            @endcan
            @if ($batch && $batch->isFinished())
                @can('create', \App\Models\ImportBatch::class)
                    <a href="{{ route('agenda.imports.create') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-primary-700">Nova importação</a>
                @endcan
            @endif
        </div>
    </header>

    @include('livewire.agenda.partials.import-stepper')

    {{-- Passo 1: envio --}}
    @if ($step === 1)
        @if (! $activeRegionalId)
            <x-nexus.alert tone="warning">Selecione uma regional no topo para importar. Os eventos entram sempre no contexto ativo.</x-nexus.alert>
        @else
            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <form wire:submit="startImport" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 dark:border-slate-800 dark:bg-slate-900"
                    x-data="{ dragging: false, uploading: false, progress: 0 }"
                    x-on:livewire-upload-start="uploading = true; progress = 0"
                    x-on:livewire-upload-finish="uploading = false"
                    x-on:livewire-upload-error="uploading = false"
                    x-on:livewire-upload-progress="progress = $event.detail.progress">
                    <div
                        data-tour="import-drop"
                        x-on:dragover.prevent="dragging = true"
                        x-on:dragleave.prevent="dragging = false"
                        x-on:drop="dragging = false"
                        :class="dragging ? 'border-primary-500 bg-primary-50/70 dark:bg-primary-900/20' : 'border-slate-300 hover:border-primary-400 dark:border-slate-700'"
                        class="relative flex min-h-56 flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed px-6 py-10 text-center transition-colors duration-200"
                    >
                        <input id="import-file" type="file" wire:model="upload" accept=".xlsx,.csv"
                            class="absolute inset-0 h-full w-full cursor-pointer opacity-0" aria-describedby="import-file-hint" />
                        <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-primary-600 text-white shadow-lg shadow-primary-600/25">
                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-width="1.8" stroke-linejoin="round" d="M6 3.5h8l4 4V20.5H6z" />
                                <path stroke-width="1.8" stroke-linejoin="round" d="M14 3.5v4h4" />
                                <path stroke-width="1.8" stroke-linecap="round" d="M9 12.5h6M9 15.5h6M12 11v7" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-base font-semibold text-slate-900 dark:text-slate-100">
                                <span x-show="!dragging">Arraste a planilha aqui ou clique para escolher</span>
                                <span x-show="dragging" x-cloak>Solte para enviar</span>
                            </p>
                            <p id="import-file-hint" class="mt-1 text-sm text-slate-500 dark:text-slate-400">.xlsx ou .csv · até {{ $maxMb }} MB · até {{ number_format($maxRows, 0, ',', '.') }} linhas</p>
                        </div>
                    </div>

                    <div x-show="uploading" x-cloak class="mt-4">
                        <div class="flex justify-between text-xs text-slate-600 dark:text-slate-300"><span>Enviando arquivo…</span><span class="import-figures" x-text="progress + '%'"></span></div>
                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div class="import-progress-fill is-running h-full rounded-full bg-primary-600" :style="'width:' + Math.max(progress, 3) + '%'"></div>
                        </div>
                    </div>

                    @if ($upload && ! $errors->has('upload'))
                        <div class="mt-4 flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 dark:bg-slate-950">
                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                <x-nexus.glyph name="check" class="h-5 w-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $upload->getClientOriginalName() }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ number_format($upload->getSize() / 1024, 0, ',', '.') }} KB · pronto para ler</p>
                            </div>
                        </div>
                    @endif

                    @error('upload') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror

                    <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <a href="{{ route('agenda.imports.template') }}" data-tour="import-template" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-3 text-sm font-semibold text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-900/30">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M12 4v11m0 0l-4-4m4 4l4-4M5 19h14" /></svg>
                            Baixar modelo da regional
                        </a>
                        <button type="submit" data-tour="import-start" @disabled(! $upload) wire:loading.attr="disabled" wire:target="startImport,upload"
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-700 disabled:cursor-not-allowed disabled:opacity-50">
                            <svg wire:loading wire:target="startImport" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" /><path d="M21 12a9 9 0 00-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" /></svg>
                            Ler planilha
                        </button>
                    </div>
                </form>

                <aside class="space-y-4 text-sm">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                        <h2 class="font-semibold text-slate-900 dark:text-slate-100">O modelo já vem pronto</h2>
                        <ul class="mt-3 space-y-2.5 text-slate-600 dark:text-slate-300">
                            <li class="flex gap-2"><x-nexus.glyph name="check" class="mt-0.5 h-4 w-4 text-primary-600" />Um exemplo de cada tipo de evento: Santa Ceia, Batismo, Reunião, Ensaio Regional…</li>
                            <li class="flex gap-2"><x-nexus.glyph name="check" class="mt-0.5 h-4 w-4 text-primary-600" />Aba com as casas, locais, salas e cargos válidos desta regional.</li>
                            <li class="flex gap-2"><x-nexus.glyph name="check" class="mt-0.5 h-4 w-4 text-primary-600" />Coluna de chave externa para reenviar sem duplicar.</li>
                        </ul>
                    </div>
                    <p class="px-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                        Cada importação guarda data, quem enviou, quem confirmou e o antes/depois de cada evento substituído.
                    </p>
                </aside>
            </div>
        @endif
    @else
        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="min-w-0 space-y-6">
                {{-- Passo 2 e gravação: progresso --}}
                @if ($batch->isProcessing())
                    @include('livewire.agenda.partials.import-progress')
                @endif

                @if ($batch->status === 'failed')
                    <section class="rounded-2xl border border-rose-200 bg-rose-50 p-5 dark:border-rose-900 dark:bg-rose-950/30">
                        <h2 class="text-base font-semibold text-rose-900 dark:text-rose-100">A planilha não pôde ser lida</h2>
                        <p class="mt-1 text-sm text-rose-800 dark:text-rose-200">{{ $batch->error_message }}</p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <a href="{{ route('agenda.imports.create') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl bg-rose-600 px-4 text-sm font-semibold text-white hover:bg-rose-700">Enviar outro arquivo</a>
                            <a href="{{ route('agenda.imports.template') }}" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-rose-800 hover:bg-rose-100 dark:text-rose-200 dark:hover:bg-rose-900/40">Baixar modelo</a>
                        </div>
                    </section>
                @endif

                @if ($batch->status === 'cancelled')
                    <x-nexus.alert tone="info">Importação cancelada. Nenhum evento foi gravado.</x-nexus.alert>
                @endif

                {{-- Passo 3: revisão --}}
                @if ($batch->status === 'review' && $summary)
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">Prévia dos eventos</h2>
                        <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">{{ $counts['all'] }} linhas lidas. Revise antes de importar.</p>
                        <p class="import-figures mt-1 text-sm text-slate-600 dark:text-slate-300">
                            <span class="font-semibold text-emerald-700 dark:text-emerald-300">{{ $counts['valid'] }} prontas</span> ·
                            <span class="font-semibold text-amber-700 dark:text-amber-300">{{ $counts['conflict'] }} com conflito</span>@if ($counts['pending'] > 0) ({{ $counts['pending'] }} sem decisão)@endif ·
                            <span class="font-semibold text-rose-700 dark:text-rose-300">{{ $counts['invalid'] }} com erro</span>
                        </p>
                        @if ($counts['conflict'] > 0 && $canReview)
                            <div class="mt-4 flex flex-col gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:items-center dark:border-slate-800">
                                <span class="text-sm text-slate-600 dark:text-slate-300">Para todos os conflitos:</span>
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" wire:click="bulk('keep')" class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">Manter os existentes</button>
                                    <button type="button" wire:click="bulk('replace')" class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">Substituir pelos da planilha</button>
                                    <button type="button" wire:click="bulk('skip')" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Ignorar repetidos</button>
                                </div>
                            </div>
                        @endif
                    </section>
                @endif

                {{-- Resultado --}}
                @if ($batch->status === 'completed')
                    <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 sm:p-6 dark:border-emerald-900 dark:bg-emerald-950/30">
                        <div class="flex items-start gap-4">
                            <span class="nexus-swal-icon inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M5 12.5l4.5 4.5L19 7.5" /></svg>
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-lg font-semibold text-emerald-950 dark:text-emerald-50">Importação concluída</h2>
                                <p class="import-figures mt-1 text-sm text-emerald-900 dark:text-emerald-100">
                                    {{ $counts['created'] }} criado(s), {{ $counts['updated'] }} substituído(s), {{ $counts['skipped'] }} ignorado(s){{ $counts['failed'] ? ', '.$counts['failed'].' com falha' : '' }}.
                                    Concluída em {{ $batch->finished_at?->format('d/m/Y \à\s H:i') }}.
                                </p>
                                <a href="{{ route('agenda.events.index') }}" wire:navigate class="mt-3 inline-flex min-h-11 items-center text-sm font-semibold text-emerald-800 underline-offset-4 hover:underline dark:text-emerald-200">Ver na agenda</a>
                            </div>
                        </div>
                    </section>
                @endif

                {{-- Lista de linhas --}}
                @if ($rows)
                    @php
                        $tabs = $batch->status === 'review'
                            ? ['all' => ['Todas', $counts['all']], 'valid' => ['Prontas', $counts['valid']], 'conflict' => ['Conflitos', $counts['conflict']], 'pending' => ['Sem decisão', $counts['pending']], 'invalid' => ['Com erro', $counts['invalid']]]
                            : ['applied' => ['Gravados', $counts['created'] + $counts['updated']], 'created' => ['Criados', $counts['created']], 'updated' => ['Substituídos', $counts['updated']], 'skipped' => ['Ignorados', $counts['skipped']], 'failed' => ['Falhas', $counts['failed']], 'all' => ['Todas', $counts['all']]];
                    @endphp
                    <section data-tour="import-review" class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-col gap-3 border-b border-slate-200 p-3 sm:p-4 lg:flex-row lg:items-center lg:justify-between dark:border-slate-800">
                            <div class="nexus-scroll -mx-1 flex gap-1 overflow-x-auto px-1" role="tablist" aria-label="Filtrar linhas">
                                @foreach ($tabs as $key => [$label, $total])
                                    <button type="button" role="tab" wire:click="$set('filter', '{{ $key }}')" aria-selected="{{ $filter === $key ? 'true' : 'false' }}"
                                        @class([
                                            'inline-flex min-h-11 shrink-0 items-center gap-2 rounded-xl px-3 text-sm font-semibold transition',
                                            'bg-slate-900 text-white dark:bg-white dark:text-slate-900' => $filter === $key,
                                            'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' => $filter !== $key,
                                        ])>
                                        {{ $label }}
                                        <span @class(['import-figures rounded-full px-1.5 text-xs', 'bg-white/20' => $filter === $key, 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' => $filter !== $key])>{{ $total }}</span>
                                    </button>
                                @endforeach
                            </div>
                            <div class="w-full lg:w-64">
                                <label for="import-search" class="sr-only">Buscar nas linhas</label>
                                <input id="import-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar título, local, chave…"
                                    class="min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm dark:border-slate-700 dark:bg-slate-950" />
                            </div>
                        </div>

                        <div class="relative">
                            <div wire:loading.flex wire:target="filter,search,gotoPage,nextPage,previousPage" class="absolute inset-0 z-10 hidden items-start justify-center bg-white/60 pt-10 dark:bg-slate-900/60">
                                <svg class="h-5 w-5 animate-spin text-primary-600" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" /><path d="M21 12a9 9 0 00-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" /></svg>
                            </div>
                            <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse ($rows as $row)
                                    @include('livewire.agenda.partials.import-row', ['mode' => $batch->status === 'review' ? 'review' : 'result'])
                                @empty
                                    <li>
                                        <x-nexus.empty-state title="Nenhuma linha aqui" description="{{ $search !== '' ? 'Nada corresponde à busca.' : 'Troque o filtro para ver as outras linhas.' }}" />
                                    </li>
                                @endforelse
                            </ul>
                        </div>
                        @if ($rows->hasPages())
                            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">{{ $rows->links() }}</div>
                        @endif
                    </section>
                @endif

                {{-- Barra de ação da revisão --}}
                @if ($batch->status === 'review' && $summary && ($canReview || $canCancel))
                    <div class="sticky bottom-3 z-20 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white/95 p-4 shadow-xl shadow-slate-900/10 backdrop-blur sm:flex-row sm:items-center sm:justify-between dark:border-slate-700 dark:bg-slate-900/95">
                        <p class="import-figures text-sm text-slate-700 dark:text-slate-200">
                            <span class="font-semibold">{{ $summary['create'] }}</span> a criar ·
                            <span class="font-semibold">{{ $summary['replace'] }}</span> a substituir ·
                            <span class="font-semibold">{{ $summary['skip'] }}</span> ignorada(s)
                            @if ($counts['pending'] > 0)
                                <span class="block text-xs font-medium text-amber-700 sm:inline sm:pl-2 dark:text-amber-300">Decida {{ $counts['pending'] }} conflito(s) para continuar.</span>
                            @endif
                        </p>
                        <div class="flex flex-col-reverse gap-2 sm:flex-row">
                            @if ($canCancel)
                                <button type="button" wire:click="$set('cancelling', true)" class="inline-flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Cancelar importação</button>
                            @endif
                            @if ($canReview)
                                <button type="button" data-tour="import-confirm" wire:click="openConfirm" @disabled($counts['pending'] > 0 || ($summary['create'] + $summary['replace']) === 0)
                                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-primary-600 px-5 text-sm font-semibold text-white shadow-sm hover:bg-primary-700 disabled:cursor-not-allowed disabled:opacity-50">
                                    Revisar e confirmar
                                </button>
                            @endif
                        </div>
                    </div>
                @endif

                @if ($canCancel && $batch->isProcessing() && $batch->status !== 'applying')
                    <div class="text-right">
                        <button type="button" wire:click="$set('cancelling', true)" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Cancelar importação</button>
                    </div>
                @endif
            </div>

            <div class="lg:sticky lg:top-20">
                @include('livewire.agenda.partials.import-timeline')
            </div>
        </div>
    @endif

    {{-- Modal: editar linha --}}
    @if ($editingRowId && $editOptions)
        <x-nexus.modal-panel id="import-edit" title="Editar linha" description="A linha é validada de novo ao salvar, incluindo conflitos." close="cancelEdit" width="sm:max-w-2xl">
            <form id="import-edit-form" wire:submit="saveEdit" class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Tipo de evento</label>
                    <div class="mt-1">
                        <x-nexus.searchable-select wire:model="edit.tipo_evento" :options="$editOptions['types']" placeholder="Escolha o tipo" search-placeholder="Buscar tipo…" />
                    </div>
                    @error('edit.tipo_evento') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="import-edit-title" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Título <span class="font-normal text-slate-500">(vazio usa o nome do tipo)</span></label>
                    <input id="import-edit-title" type="text" wire:model="edit.titulo" autofocus class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm dark:border-slate-700 dark:bg-slate-950" />
                </div>
                <div>
                    <label for="import-edit-date" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Data</label>
                    <input id="import-edit-date" type="date" wire:model="edit.data" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm dark:border-slate-700 dark:bg-slate-950" />
                    @error('edit.data') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="import-edit-start" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Início</label>
                        <input id="import-edit-start" type="time" wire:model="edit.inicio" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm dark:border-slate-700 dark:bg-slate-950" />
                        @error('edit.inicio') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                    </div>
                    <div>
                        <label for="import-edit-end" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Fim</label>
                        <input id="import-edit-end" type="time" wire:model="edit.fim" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm dark:border-slate-700 dark:bg-slate-950" />
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Casa ou local</label>
                    <div class="mt-1">
                        <x-nexus.searchable-select wire:model="edit.casa_ou_local" :options="$editOptions['places']" empty-label="Sem local" placeholder="Sem local" search-placeholder="Buscar casa ou local…" />
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Sala</label>
                    <div class="mt-1">
                        <x-nexus.searchable-select wire:model="edit.sala" :options="$editOptions['rooms']" empty-label="Sem sala" placeholder="Sem sala" search-placeholder="Buscar sala…" />
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Situação</label>
                    <div class="mt-1">
                        <x-nexus.searchable-select wire:model="edit.status" :options="$editOptions['statuses']" search-placeholder="Buscar…" />
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label for="import-edit-notes" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Observações</label>
                    <textarea id="import-edit-notes" wire:model="edit.observacoes" rows="3" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"></textarea>
                </div>
            </form>
            <x-slot:footer>
                <button type="button" wire:click="cancelEdit" class="inline-flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">Descartar</button>
                <button type="submit" form="import-edit-form" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-primary-600 px-5 text-sm font-semibold text-white hover:bg-primary-700 disabled:opacity-50">Salvar e validar</button>
            </x-slot:footer>
        </x-nexus.modal-panel>
    @endif

    {{-- Modal: confirmar importação --}}
    @if ($confirming && $summary)
        <x-nexus.modal-panel id="import-confirm" title="Confirmar importação" description="Confira o resumo. Depois de confirmar, os eventos são gravados em segundo plano." close="$set('confirming', false)">
            <dl class="import-figures divide-y divide-slate-100 rounded-xl border border-slate-200 text-sm dark:divide-slate-800 dark:border-slate-800">
                <div class="flex items-center justify-between px-4 py-3">
                    <dt class="text-slate-600 dark:text-slate-300">Eventos novos</dt>
                    <dd class="text-base font-semibold text-emerald-700 dark:text-emerald-300">{{ $summary['create'] }}</dd>
                </div>
                <div class="flex items-center justify-between px-4 py-3">
                    <dt class="text-slate-600 dark:text-slate-300">Eventos existentes substituídos</dt>
                    <dd class="text-base font-semibold text-primary-700 dark:text-primary-300">{{ $summary['replace'] }}</dd>
                </div>
                <div class="flex items-center justify-between px-4 py-3">
                    <dt class="text-slate-600 dark:text-slate-300">Linhas ignoradas</dt>
                    <dd class="text-base font-semibold text-slate-700 dark:text-slate-200">{{ $summary['skip'] }}</dd>
                </div>
            </dl>

            <p class="mt-4 text-sm text-slate-600 dark:text-slate-300">
                Os novos eventos entram com a situação de cada linha (rascunho, pendente ou publicado quando você aprova). Tudo fica registrado no histórico com o seu nome.
            </p>

            @if ($summary['replace'] > 0)
                <div class="mt-4">
                    <label for="import-justification" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Por que substituir eventos existentes?</label>
                    <textarea id="import-justification" wire:model="justification" rows="3" autofocus placeholder="Ex.: datas corrigidas pela agenda oficial 2027."
                        class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"></textarea>
                    @error('justification') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                </div>
            @endif
            @error('confirm') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
            @error('resolution') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror

            <x-slot:footer>
                <button type="button" wire:click="$set('confirming', false)" class="inline-flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">Voltar à revisão</button>
                <button type="button" wire:click="confirmImport" wire:loading.attr="disabled" wire:target="confirmImport" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary-600 px-5 text-sm font-semibold text-white hover:bg-primary-700 disabled:opacity-50">
                    <svg wire:loading wire:target="confirmImport" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" /><path d="M21 12a9 9 0 00-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" /></svg>
                    Importar {{ $summary['create'] + $summary['replace'] }} evento(s)
                </button>
            </x-slot:footer>
        </x-nexus.modal-panel>
    @endif

    {{-- Modal: cancelar --}}
    @if ($cancelling && $canCancel)
        <x-nexus.modal-panel id="import-cancel" title="Cancelar esta importação?" description="Nenhum evento foi gravado ainda. O registro fica no histórico como cancelado." close="$set('cancelling', false)">
            <p class="text-sm text-slate-600 dark:text-slate-300">A planilha enviada é apagada do servidor.</p>
            <x-slot:footer>
                <button type="button" wire:click="$set('cancelling', false)" autofocus class="inline-flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">Continuar revisando</button>
                <button type="button" wire:click="cancelBatch" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-rose-600 px-5 text-sm font-semibold text-white hover:bg-rose-700">Cancelar importação</button>
            </x-slot:footer>
        </x-nexus.modal-panel>
    @endif
</div>
