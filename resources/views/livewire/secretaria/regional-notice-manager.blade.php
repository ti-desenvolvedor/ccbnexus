<div class="space-y-4" data-tour="notices-page">
    <div>
        <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">Avisos do boletim</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
            Permanentes (Halloween, Eleições…) entram em todas as listas. Os demais entram quando a vigência cruza o período da lista (não a data de emissão).
        </p>
        <x-nexus.screen-tour id="secretaria-bulletin" />
    </div>

    @if (! $activeRegionalId)
        <x-nexus.alert tone="warning" data-tour="notices-context">Selecione uma regional no topo para listar e cadastrar avisos.</x-nexus.alert>
    @else
        <p data-tour="notices-context" class="text-sm text-slate-600 dark:text-slate-300">Os avisos desta tela são da regional ativa.</p>
    @endif

    @if (session('status'))
        <x-nexus.alert tone="success">{{ session('status') }}</x-nexus.alert>
    @endif

    @if ($activeRegionalId)
        <form wire:submit="save" data-progress="marked" data-tour="notices-form" class="grid w-full min-w-0 gap-3 rounded-xl border border-slate-200 p-4 md:grid-cols-2 dark:border-slate-800">
            <x-nexus.form-progress />
            <div class="md:col-span-2">
                <label for="notice-title" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Título</label>
                <input id="notice-title" type="text" wire:model="title" data-progress-field class="mt-1 w-full min-h-11 rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950" />
                @error('title') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
            </div>
            <div class="md:col-span-2">
                <label for="notice-body" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Texto</label>
                <textarea id="notice-body" wire:model="body" data-progress-field rows="4" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950"></textarea>
                @error('body') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
            </div>
            <div>
                <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Categoria</label>
                <div class="mt-1">
                    <x-nexus.searchable-select
                        data-progress-field
                        wire:model="category"
                        search-placeholder="Buscar categoria..."
                        :options="[
                            ['value' => 'geral', 'label' => 'Geral'],
                            ['value' => 'bras', 'label' => 'Brás'],
                            ['value' => 'circular', 'label' => 'Circular'],
                        ]"
                    />
                </div>
            </div>
            <div>
                <label for="notice-sort" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Ordem no boletim</label>
                <input id="notice-sort" type="number" wire:model="sort_order" min="0" max="9999" class="mt-1 w-28 min-h-11 rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950" />
            </div>
            <label class="inline-flex min-h-11 items-center gap-2 text-sm md:col-span-2">
                <input type="checkbox" wire:model="is_standing" class="rounded" />
                Sempre na Lista de Batismos (aviso permanente)
            </label>
            <div class="grid gap-3 sm:grid-cols-2 md:col-span-2">
                <div>
                    <label for="notice-valid-from" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Válido de</label>
                    <input id="notice-valid-from" type="date" wire:model="valid_from" data-progress-field class="mt-1 w-full min-h-11 rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950" />
                    @error('valid_from') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                </div>
                <div>
                    <label for="notice-valid-until" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Válido até</label>
                    <input id="notice-valid-until" type="date" wire:model="valid_until" data-progress-field class="mt-1 w-full min-h-11 rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950" />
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
            <label for="notice-search" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Buscar</label>
            <input id="notice-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Título ou texto…" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950" />
        </div>
        <div class="w-full sm:w-44">
            <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Categoria</label>
            <div class="mt-1">
                <x-nexus.searchable-select
                    wire:model.live="categoryFilter"
                    placeholder="Todas"
                    search-placeholder="Buscar…"
                    :options="[
                        ['value' => '', 'label' => 'Todas'],
                        ['value' => 'geral', 'label' => 'Geral'],
                        ['value' => 'bras', 'label' => 'Brás'],
                        ['value' => 'circular', 'label' => 'Circular'],
                    ]"
                />
            </div>
        </div>
        <div class="w-full sm:w-44">
            <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Tipo</label>
            <div class="mt-1">
                <x-nexus.searchable-select
                    wire:model.live="kindFilter"
                    placeholder="Todos"
                    search-placeholder="Buscar…"
                    :options="[
                        ['value' => '', 'label' => 'Todos'],
                        ['value' => 'standing', 'label' => 'Permanentes'],
                        ['value' => 'dated', 'label' => 'Com vigência'],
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

    <ul data-tour="notices-list" class="divide-y rounded-xl border border-slate-200 dark:border-slate-800">
        @forelse ($notices as $n)
            <li wire:key="notice-{{ $n->id }}" class="flex flex-col gap-2 p-3 text-sm sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <strong class="text-slate-900 dark:text-slate-100">{{ $n->title }}</strong>
                    <span class="text-slate-500">({{ $n->category }})</span>
                    @if ($n->is_standing)
                        <span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-amber-800 dark:bg-amber-950/50 dark:text-amber-200">Permanente</span>
                    @endif
                    <div class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                        @if ($n->is_standing)
                            Em todas as listas · ordem {{ $n->sort_order }}
                        @else
                            Válido {{ $n->valid_from->format('d/m/Y') }} – {{ $n->valid_until->format('d/m/Y') }} · ordem {{ $n->sort_order }}
                        @endif
                    </div>
                </div>
                @if ($activeRegionalId)
                    <button type="button" wire:click="edit({{ $n->id }})" class="inline-flex min-h-11 shrink-0 items-center font-semibold text-primary-700 underline dark:text-primary-300">Editar</button>
                @endif
            </li>
        @empty
            <li class="p-4">
                <x-nexus.empty-state
                    title="Nenhum aviso neste contexto"
                    description="{{ $activeRegionalId ? ($search !== '' || $categoryFilter !== '' || $kindFilter !== '' || $periodFilter !== '' ? 'Nada corresponde aos filtros.' : 'Cadastre o primeiro aviso no formulário acima.') : 'Escolha a regional no topo para ver os avisos.' }}"
                />
            </li>
        @endforelse
    </ul>
    @if ($notices instanceof \Illuminate\Contracts\Pagination\Paginator && $notices->hasPages())
        <div>{{ $notices->links() }}</div>
    @endif
</div>
