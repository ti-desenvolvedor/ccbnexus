<div class="space-y-4" data-tour="users-scoped">
    <div>
        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Acessos escopados</h3>
        <p class="mt-1 text-xs text-slate-500">Cargos da igreja são outro menu. Isto define <strong>onde</strong> e <strong>que tipos</strong> o utilizador opera no sistema. Tipos vazios = todos no âmbito.</p>
    </div>

    <form wire:submit="save" class="grid gap-3 rounded-xl border border-slate-200 p-3 dark:border-slate-800 md:grid-cols-2">
        <div>
            <label class="text-xs font-semibold">Papel (atalho Spatie)</label>
            <x-nexus.searchable-select wire:model="role_id" class="mt-1" empty-label="—" search-placeholder="Buscar…" :options="$roles" />
        </div>
        <div>
            <label class="text-xs font-semibold">Regional</label>
            <x-nexus.searchable-select wire:model.live="regional_id" class="mt-1" empty-label="—" search-placeholder="Buscar…" :options="$regionals" />
        </div>
        <div>
            <label class="text-xs font-semibold">Administração (opcional)</label>
            <x-nexus.searchable-select wire:model="administration_id" class="mt-1" empty-label="Nível regional" search-placeholder="Buscar…" :options="$administrations" />
        </div>
        <div class="md:col-span-2">
            <label class="text-xs font-semibold">Tipos de evento permitidos</label>
            <div class="mt-2 grid gap-1 sm:grid-cols-2">
                @foreach ($eventTypes as $t)
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="event_type_ids" value="{{ $t->id }}" class="rounded" />
                        <span>{{ $t->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>
        <div class="flex flex-wrap gap-2 md:col-span-2">
            <button type="submit" class="inline-flex min-h-11 items-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white">Adicionar atribuição</button>
            <button type="button" wire:click="backfill" class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold dark:border-slate-800">Backfill da home</button>
        </div>
    </form>

    <ul class="divide-y rounded-xl border border-slate-200 dark:border-slate-800">
        @forelse ($assignments as $a)
            <li class="flex flex-col gap-2 p-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="font-semibold">{{ $a->role?->name ?? '—' }} · {{ $a->regional?->name }}</div>
                    <div class="text-xs text-slate-500">
                        {{ $a->administration?->name ?? 'Nível regional' }}
                        · tipos: {{ $a->eventTypes->isEmpty() ? 'todos' : $a->eventTypes->pluck('name')->implode(', ') }}
                    </div>
                </div>
                <button type="button" wire:click="deleteAssignment({{ $a->id }})" class="font-semibold text-rose-700 underline dark:text-rose-300">Remover</button>
            </li>
        @empty
            <li class="p-4 text-sm text-slate-500">Sem atribuições escopadas. Use Backfill ou adicione acima.</li>
        @endforelse
    </ul>
</div>
