<div class="space-y-4">
    <div>
        <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">Coletas especiais</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Programadas ou urgentes. Entram na Lista de Batismos quando a vigência cruza o período da lista (não a data de emissão).</p>
    </div>

    @if (! $activeRegionalId)
        <x-nexus.alert tone="warning">Selecione uma regional no topo para listar e cadastrar coletas.</x-nexus.alert>
    @endif

    @if (session('status'))
        <x-nexus.alert tone="success">{{ session('status') }}</x-nexus.alert>
    @endif

    @if ($activeRegionalId)
        <form wire:submit="save" data-progress="marked" class="grid w-full min-w-0 gap-3 rounded-xl border border-slate-200 p-4 md:grid-cols-2 dark:border-slate-800">
            <x-nexus.form-progress />
            <div>
                <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Modo</label>
                <div class="mt-1">
                    <x-nexus.searchable-select
                        data-progress-field
                        wire:model="mode"
                        search-placeholder="Buscar modo..."
                        :options="[
                            ['value' => 'programada', 'label' => 'Programada'],
                            ['value' => 'urgente', 'label' => 'Sem agendamento (urgente)'],
                        ]"
                    />
                </div>
            </div>
            <div>
                <label for="collection-title" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Título</label>
                <input id="collection-title" type="text" wire:model="title" data-progress-field class="mt-1 w-full min-h-11 rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950" />
                @error('title') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
            </div>
            <div class="md:col-span-2">
                <label for="collection-body" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Texto</label>
                <textarea id="collection-body" wire:model="body" data-progress-field rows="3" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950"></textarea>
                @error('body') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
            </div>
            <div class="grid gap-3 md:col-span-2 lg:grid-cols-3">
                <div>
                    <label for="collection-on" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Data da coleta</label>
                    <input id="collection-on" type="date" wire:model="collection_on" class="mt-1 w-full min-h-11 rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950" />
                    @error('collection_on') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                </div>
                <div>
                    <label for="collection-valid-from" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Válido de</label>
                    <input id="collection-valid-from" type="date" wire:model="valid_from" data-progress-field class="mt-1 w-full min-h-11 rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950" />
                    @error('valid_from') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                </div>
                <div>
                    <label for="collection-valid-until" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Válido até</label>
                    <input id="collection-valid-until" type="date" wire:model="valid_until" data-progress-field class="mt-1 w-full min-h-11 rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950" />
                    @error('valid_until') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                </div>
            </div>
            <div class="flex flex-wrap gap-2 md:col-span-2">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white">{{ $editingId ? 'Atualizar' : 'Guardar' }}</button>
                <button type="button" wire:click="resetForm" class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold dark:border-slate-800">{{ $editingId ? 'Cancelar edição' : 'Limpar' }}</button>
            </div>
        </form>
    @endif

    <div class="flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:items-end">
        <div class="w-full max-w-md">
            <label for="collection-search" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Buscar</label>
            <input id="collection-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Título ou texto…" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950" />
        </div>
        <div class="w-full sm:w-48">
            <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Modo</label>
            <div class="mt-1">
                <x-nexus.searchable-select
                    wire:model.live="modeFilter"
                    placeholder="Todos"
                    search-placeholder="Buscar…"
                    :options="[
                        ['value' => '', 'label' => 'Todos'],
                        ['value' => 'programada', 'label' => 'Programada'],
                        ['value' => 'urgente', 'label' => 'Urgente'],
                    ]"
                />
            </div>
        </div>
        <div class="w-full sm:w-48">
            <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Vigência</label>
            <div class="mt-1">
                <x-nexus.searchable-select
                    wire:model.live="periodFilter"
                    placeholder="Todas"
                    search-placeholder="Buscar…"
                    :options="[
                        ['value' => '', 'label' => 'Todas'],
                        ['value' => 'active', 'label' => 'Em vigor hoje'],
                        ['value' => 'upcoming', 'label' => 'Ainda não começaram'],
                        ['value' => 'past', 'label' => 'Já terminaram'],
                    ]"
                />
            </div>
        </div>
    </div>

    <ul class="divide-y rounded-xl border border-slate-200 dark:border-slate-800">
        @forelse ($rows as $r)
            <li wire:key="collection-{{ $r->id }}" class="flex flex-col gap-2 p-3 text-sm sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <strong class="text-slate-900 dark:text-slate-100">{{ $r->title }}</strong>
                    <span class="text-slate-500">· {{ $r->mode === 'urgente' ? 'Urgente' : 'Programada' }}</span>
                    <div class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                        @if ($r->collection_on)
                            Coleta em {{ $r->collection_on->format('d/m/Y') }} ·
                        @endif
                        Válido {{ $r->valid_from->format('d/m/Y') }} – {{ $r->valid_until->format('d/m/Y') }}
                    </div>
                </div>
                @if ($activeRegionalId)
                    <button type="button" wire:click="edit({{ $r->id }})" class="inline-flex min-h-11 shrink-0 items-center font-semibold text-primary-700 underline dark:text-primary-300">Editar</button>
                @endif
            </li>
        @empty
            <li class="p-4">
                <x-nexus.empty-state
                    title="Nenhuma coleta neste contexto"
                    description="{{ $activeRegionalId ? ($search !== '' || $modeFilter !== '' || $periodFilter !== '' ? 'Nada corresponde aos filtros.' : 'Cadastre a primeira coleta no formulário acima.') : 'Escolha a regional no topo para ver as coletas.' }}"
                />
            </li>
        @endforelse
    </ul>
    @if ($rows instanceof \Illuminate\Contracts\Pagination\Paginator && $rows->hasPages())
        <div>{{ $rows->links() }}</div>
    @endif
</div>
