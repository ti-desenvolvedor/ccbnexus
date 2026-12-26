<div class="grid gap-6 lg:grid-cols-3">
    <x-ui.card class="lg:col-span-1">
        <div class="flex items-center justify-between gap-2">
            <label for="event-type-search" class="text-xs font-semibold text-slate-500">Buscar tipo ou sigla</label>
            <button type="button" wire:click="startCreate" class="text-xs font-semibold text-primary-700 hover:underline dark:text-primary-300">Novo tipo</button>
        </div>
        <input id="event-type-search" type="search" wire:model.live.debounce.300ms="search" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950" placeholder="RLA, batismo, organistas…" />
        <label class="mt-2 flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
            <input type="checkbox" wire:model.live="showInactive" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500 dark:border-slate-700" />
            Mostrar tipos desativados
        </label>
        <ul class="mt-3 max-h-[32rem] space-y-1 overflow-y-auto">
            @forelse ($types as $type)
                <li wire:key="event-type-{{ $type->id }}">
                    <button type="button" wire:click="edit({{ $type->id }})" @class([
                        'w-full rounded-lg px-3 py-2 text-left text-sm',
                        'bg-primary-600 text-white' => ! $creating && $editing_id === $type->id,
                        'hover:bg-slate-100 dark:hover:bg-slate-900' => $creating || $editing_id !== $type->id,
                        'opacity-60' => ! $type->is_active,
                    ])>
                        <span class="block font-semibold">
                            {{ $type->name }}
                            @unless ($type->is_active)
                                <span class="text-xs font-normal">(desativado)</span>
                            @endunless
                        </span>
                        @if (filled($type->full_name))
                            <span class="block text-xs opacity-80">{{ $type->full_name }}</span>
                        @endif
                        <span class="block text-xs opacity-70">{{ $type->audiencePreset?->report_layout ?: 'sem modelo' }}</span>
                    </button>
                </li>
            @empty
                <li class="px-2 py-4 text-sm text-slate-500">Nenhum tipo encontrado.</li>
            @endforelse
        </ul>
    </x-ui.card>

    <x-ui.card class="lg:col-span-2">
        @if (session('status') && ! $editing_id && ! $creating)
            <x-nexus.alert tone="success">{{ session('status') }}</x-nexus.alert>
        @endif
        @if (! $editing_id && ! $creating)
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Escolha um tipo à esquerda ou clique em Novo tipo. A sigla aparece na agenda e o nome por extenso ajuda a encontrar o tipo. O texto do modelo entra na lista de batismos.</p>
        @else
            <form wire:submit="save" data-progress="marked" class="space-y-4">
                <x-nexus.form-progress />
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="text-xs font-semibold text-slate-500" for="event-type-name">Sigla ou nome curto</label>
                        <input id="event-type-name" type="text" wire:model="name" data-progress-field class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950" placeholder="Ex.: RLA" />
                        @error('name') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-semibold text-slate-500" for="event-type-full-name">Nome por extenso</label>
                        <input id="event-type-full-name" type="text" wire:model="full_name" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950" placeholder="Ex.: Reunião Local Administrativa" />
                        @error('full_name') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="text-xs font-semibold text-slate-500" for="event-type-order">Ordem nas listas</label>
                        <input id="event-type-order" type="number" min="0" wire:model="sort_order" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950" placeholder="Automática" />
                        @error('sort_order') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                    </div>
                    <fieldset class="sm:col-span-2">
                        <legend class="text-xs font-semibold text-slate-500">Situação e padrões do evento novo</legend>
                        <div class="mt-2 space-y-2 text-sm text-slate-700 dark:text-slate-200">
                            <label class="flex items-center gap-2">
                                <input type="checkbox" wire:model="is_active" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500 dark:border-slate-700" />
                                Ativo (aparece ao criar eventos e nos filtros)
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="checkbox" wire:model="include_on_bulletin" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500 dark:border-slate-700" />
                                Entra na lista de batismos por padrão
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="checkbox" wire:model="whatsapp_enabled" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500 dark:border-slate-700" />
                                Aviso de WhatsApp ligado por padrão
                            </label>
                        </div>
                    </fieldset>
                </div>

                <fieldset>
                    <legend class="text-xs font-semibold text-slate-500">Onde o tipo pode ser usado</legend>
                    @if ($canEditScopes)
                        <div class="mt-2 flex flex-col gap-2 text-sm text-slate-700 sm:flex-row sm:gap-6 dark:text-slate-200">
                            <label class="flex items-center gap-2">
                                <input type="checkbox" wire:model="scopes" value="regional" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500 dark:border-slate-700" />
                                Regional
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="checkbox" wire:model="scopes" value="administration" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500 dark:border-slate-700" />
                                Administração
                            </label>
                        </div>
                        @error('scopes') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                    @else
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                            {{ collect($scopes)->map(fn ($s) => $s === 'administration' ? 'Administração' : 'Regional')->implode(' e ') }}
                            <span class="text-xs text-slate-500">— só o super-admin altera.</span>
                        </p>
                    @endif
                </fieldset>

                <div>
                    <label class="text-xs font-semibold text-slate-500">Como a lista mostra este tipo</label>
                    <x-nexus.searchable-select
                        wire:model="report_layout"
                        data-progress-field
                        class="mt-1"
                        search-placeholder="Buscar modelo..."
                        :options="collect($layouts)->map(fn ($label, $value) => ['value' => (string) $value, 'label' => (string) $label])"
                    />
                </div>
                <div wire:key="paragraph-editor-{{ $editing_id }}">
                    <label class="text-xs font-semibold text-slate-500">Texto do modelo</label>
                    <p class="mt-1 text-xs text-slate-500">Negrito, itálico, sublinhado e marcadores. O botão Inserir campo coloca data, hora, local e os outros dados do evento no cursor.</p>
                    <div class="mt-2">
                        <x-ui.simple-editor model="paragraph" :value="$paragraph" :fields="$fields" live placeholder="Escreva o texto do modelo…" body-class="min-h-56" />
                    </div>
                    @error('paragraph') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                </div>
                @if ($preview !== '')
                    <div>
                        <div class="text-xs font-semibold text-slate-500">Pré-visualização com data de exemplo</div>
                        <div class="mt-2 rounded-xl bg-slate-50 p-3 text-sm text-slate-800 dark:bg-slate-950 dark:text-slate-100 [&_b]:font-bold [&_em]:italic [&_i]:italic [&_ol]:list-decimal [&_ol]:pl-5 [&_strong]:font-bold [&_u]:underline [&_ul]:my-1 [&_ul]:list-disc [&_ul]:pl-5">{!! \App\Support\SimpleRichText::toHtml($preview) !!}</div>
                    </div>
                @endif
                @if (session('status'))
                    <x-nexus.alert tone="success">{{ session('status') }}</x-nexus.alert>
                @endif
                @error('delete') <x-nexus.alert tone="danger">{{ $message }}</x-nexus.alert> @enderror

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <x-ui.button type="submit">{{ $creating ? 'Criar tipo' : 'Guardar tipo' }}</x-ui.button>

                    @if ($editing_id && $usage)
                        @if ($usage['events'] > 0 || $usage['assignments'] > 0)
                            <p class="text-xs text-slate-500">Em uso: {{ $usage['events'] }} evento(s), {{ $usage['assignments'] }} acesso(s). Para tirar de uso, desmarque Ativo.</p>
                        @elseif ($confirmingDelete)
                            <div class="flex items-center gap-2">
                                <span class="text-sm text-slate-700 dark:text-slate-200">Excluir «{{ $name }}»?</span>
                                <x-ui.button type="button" variant="danger" wire:click="delete">Excluir</x-ui.button>
                                <x-ui.button type="button" variant="ghost" wire:click="$set('confirmingDelete', false)">Cancelar</x-ui.button>
                            </div>
                        @else
                            <x-ui.button type="button" variant="ghost" wire:click="$set('confirmingDelete', true)">Excluir tipo</x-ui.button>
                        @endif
                    @endif
                </div>
            </form>
        @endif
    </x-ui.card>
</div>
