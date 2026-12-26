<div>
    <div
        x-cloak
        x-show="$wire.open"
        x-transition.opacity
        class="fixed inset-0 z-[70]"
        :aria-hidden="!$wire.open"
    >
        <div
            class="absolute inset-0 bg-slate-950/50"
            wire:click="close"
        ></div>

        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="event-quick-drawer-title"
            class="absolute inset-x-0 bottom-0 flex max-h-[92dvh] flex-col rounded-t-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900 sm:inset-y-0 sm:left-auto sm:right-0 sm:max-h-none sm:w-full sm:max-w-md sm:rounded-none sm:rounded-l-2xl sm:border-l"
            @keydown.escape.window="$wire.close()"
        >
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-4 dark:border-slate-700">
                <div class="min-w-0">
                    <h2 id="event-quick-drawer-title" class="text-lg font-semibold text-slate-900 dark:text-slate-100">
                        @if ($mode === 'occurrence')
                            {{ __('Alterar só esta data') }}
                        @else
                            {{ $mode === 'edit' ? __('Editar evento') : __('Novo evento') }}
                        @endif
                    </h2>
                    <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">
                        @if ($mode === 'occurrence')
                            {{ $title }}
                        @else
                            {{ __('Campos principais. Use o formulário completo para o restante.') }}
                        @endif
                    </p>
                </div>
                <button
                    type="button"
                    wire:click="close"
                    class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                    aria-label="{{ __('Fechar') }}"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6L6 18" /></svg>
                </button>
            </div>

            @if ($mode === 'occurrence')
                @include('livewire.agenda.partials.occurrence-drawer-form')
            @else
            <form wire:submit="save" class="flex min-h-0 flex-1 flex-col">
                <div class="nexus-scroll flex-1 space-y-4 overflow-y-auto px-4 py-4">
                    <div>
                        <label for="quick-title" class="block text-sm font-medium text-slate-900 dark:text-slate-100">{{ __('Título') }} <span class="text-red-600">*</span></label>
                        <input id="quick-title" type="text" wire:model="title" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-base dark:border-slate-700 dark:bg-slate-950" />
                        @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="quick-starts" class="block text-sm font-medium text-slate-900 dark:text-slate-100">{{ __('Início') }} <span class="text-red-600">*</span></label>
                            <input id="quick-starts" type="datetime-local" wire:model="starts_at" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-base dark:border-slate-700 dark:bg-slate-950" />
                            @error('starts_at') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="quick-ends" class="block text-sm font-medium text-slate-900 dark:text-slate-100">{{ __('Fim') }} <span class="text-red-600">*</span></label>
                            <input id="quick-ends" type="datetime-local" wire:model="ends_at" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-base dark:border-slate-700 dark:bg-slate-950" />
                            @error('ends_at') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <x-input-label for="quick-type" :value="__('Tipo')" />
                        <x-nexus.searchable-select
                            id="quick-type"
                            wire:model="event_type_id"
                            class="mt-1"
                            search-placeholder="{{ __('Buscar tipo...') }}"
                            :options="$types->map(fn ($t) => ['value' => $t->id, 'label' => $t->name])"
                        />
                        @error('event_type_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <x-input-label for="quick-location" :value="__('Local')" />
                        <x-nexus.searchable-select
                            id="quick-location"
                            wire:model="location_id"
                            class="mt-1"
                            search-placeholder="{{ __('Buscar local...') }}"
                            :options="collect([['value' => '', 'label' => __('Sem local')]])->merge($locations->map(fn ($l) => ['value' => $l->id, 'label' => $l->name]))"
                        />
                        @error('location_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <x-input-label for="quick-status" :value="__('Situação')" />
                        <x-nexus.searchable-select
                            id="quick-status"
                            wire:model="status"
                            class="mt-1"
                            search-placeholder="{{ __('Buscar situação...') }}"
                            :options="collect([
                                ['value' => 'draft', 'label' => __('Rascunho')],
                                ['value' => 'pending_approval', 'label' => __('Pendente')],
                                ['value' => 'published', 'label' => __('Publicado')],
                            ])"
                        />
                        @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-col gap-2 border-t border-slate-200 px-4 py-4 dark:border-slate-700 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <a href="{{ $this->fullEditorUrl() }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-100 dark:hover:bg-slate-800">
                            {{ __('Abrir completo') }}
                        </a>
                        @if ($eventId && in_array($mode, ['edit', 'occurrence'], true))
                            @can('create', \App\Models\Event::class)
                                <a href="{{ route('agenda.events.create', ['duplicar' => $eventId]) }}" wire:navigate class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-100 dark:hover:bg-slate-800">
                                    <x-nexus.glyph name="copy" class="h-4 w-4" />
                                    {{ __('Duplicar') }}
                                </a>
                            @endcan
                        @endif
                    </div>
                    <div class="flex gap-2">
                        <button type="button" wire:click="close" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold sm:flex-none dark:border-slate-700">{{ __('Cancelar') }}</button>
                        <button type="submit" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700 sm:flex-none" wire:loading.attr="disabled">{{ __('Guardar') }}</button>
                    </div>
                </div>
            </form>
            @endif
        </div>
    </div>
</div>
