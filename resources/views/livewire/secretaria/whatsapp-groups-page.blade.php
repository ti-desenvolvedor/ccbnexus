<div class="space-y-4" data-tour="wa-groups-page">
    <div>
        <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">{{ __('Grupos WhatsApp') }}</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
            {{ __('Destinos para avisos de eventos. Desativar esconde o grupo nos formulários; remover apaga o vínculo com eventos.') }}
        </p>
        <x-nexus.screen-tour id="whatsapp-groups" />
    </div>

    @if (! $activeRegionalId)
        <x-nexus.alert tone="warning" data-tour="wa-groups-context">{{ __('Selecione uma regional no topo para listar e gerir grupos.') }}</x-nexus.alert>
    @else
        <p data-tour="wa-groups-context" class="text-sm text-slate-600 dark:text-slate-300">{{ __('Os grupos desta tela são da regional ativa.') }}</p>
    @endif

    @if (session('status'))
        <x-nexus.alert tone="success">{{ session('status') }}</x-nexus.alert>
    @endif

    @if ($activeRegionalId)
        <form wire:submit="save" data-progress="marked" data-tour="wa-groups-form" class="grid w-full min-w-0 gap-3 rounded-xl border border-slate-200 p-4 md:grid-cols-2 dark:border-slate-800">
            <x-nexus.form-progress class="md:col-span-2" />
            <div>
                <label for="wa-group-name" class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Nome') }} *</label>
                <input
                    id="wa-group-name"
                    type="text"
                    wire:model="name"
                    data-progress-field
                    placeholder="{{ __('Nome do grupo') }}"
                    class="mt-1 block min-h-11 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950"
                />
                @error('name') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
            </div>
            <div>
                <label for="wa-group-hint" class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Dica / link') }}</label>
                <input
                    id="wa-group-hint"
                    type="text"
                    wire:model="invite_hint"
                    placeholder="{{ __('Opcional') }}"
                    class="mt-1 block min-h-11 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950"
                />
                @error('invite_hint') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
            </div>
            <label class="inline-flex min-h-11 items-center gap-2 text-sm md:col-span-2">
                <input type="checkbox" wire:model="is_active" class="rounded" />
                {{ __('Ativo (aparece na ficha do evento)') }}
            </label>
            <div class="flex flex-wrap gap-2 md:col-span-2">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white">
                    {{ $editingId ? __('Atualizar') : __('Guardar') }}
                </button>
                <button type="button" wire:click="resetForm" class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold dark:border-slate-800">
                    {{ $editingId ? __('Cancelar edição') : __('Limpar') }}
                </button>
            </div>
        </form>
    @endif

    @if ($activeRegionalId && $groups->isEmpty())
        <div data-tour="wa-groups-empty">
        <x-nexus.empty-state
            title="{{ __('Nenhum grupo nesta regional') }}"
            description="{{ __('Cadastre o primeiro grupo no formulário acima.') }}"
        />
        </div>
    @elseif ($activeRegionalId)
        <ul data-tour="wa-groups-list" class="divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200 dark:divide-slate-800 dark:border-slate-800">
            @foreach ($groups as $g)
                <li wire:key="wa-group-{{ $g->id }}" class="flex flex-col gap-3 p-3 sm:flex-row sm:items-center sm:justify-between {{ $g->is_active ? '' : 'bg-slate-50 opacity-80 dark:bg-slate-900/50' }}">
                    <div class="min-w-0 text-sm">
                        <p class="font-semibold text-slate-900 dark:text-slate-100">
                            {{ $g->name }}
                            @unless ($g->is_active)
                                <span class="ml-1 text-xs font-semibold text-slate-500">({{ __('inativo') }})</span>
                            @endunless
                        </p>
                        @if ($g->invite_hint)
                            <p class="mt-0.5 text-slate-600 dark:text-slate-300">{{ $g->invite_hint }}</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            wire:click="edit({{ $g->id }})"
                            class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 px-3 text-sm font-semibold text-primary-700 dark:border-slate-700 dark:text-primary-300"
                        >{{ __('Editar') }}</button>
                        <button
                            type="button"
                            wire:click="toggleActive({{ $g->id }})"
                            class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 px-3 text-sm font-semibold dark:border-slate-700"
                        >{{ $g->is_active ? __('Desativar') : __('Reativar') }}</button>
                        <button
                            type="button"
                            wire:click="delete({{ $g->id }})"
                            wire:confirm="{{ __('Remover este grupo de forma permanente? Os eventos deixam de referenciá-lo.') }}"
                            class="inline-flex min-h-11 items-center rounded-xl border border-rose-200 px-3 text-sm font-semibold text-rose-700 dark:border-rose-900 dark:text-rose-300"
                        >{{ __('Remover') }}</button>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
