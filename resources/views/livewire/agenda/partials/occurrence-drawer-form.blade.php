<form wire:submit="save" class="flex min-h-0 flex-1 flex-col">
    <div class="nexus-scroll flex-1 space-y-4 overflow-y-auto px-4 py-4">
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-3 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-100">
            <p>{{ __('Esta data faz parte de uma série. O que mudar aqui vale só para ela; as outras datas continuam iguais.') }}</p>
            <p class="mt-1">{{ __('Data prevista pela série:') }} <strong class="first-letter:uppercase">{{ $seriesSlotLabel }}</strong></p>
            @if ($occurrenceCancelled)
                <p class="mt-2 font-semibold">{{ __('Esta data está cancelada.') }}</p>
            @elseif ($occurrenceIsException)
                <p class="mt-2 font-semibold">{{ __('Esta data já foi remarcada.') }}</p>
            @endif
            @if ($exceptionReason !== '')
                <p class="mt-1">{{ __('Motivo registrado:') }} {{ $exceptionReason }}</p>
            @endif
        </div>

        @unless ($occurrenceCancelled)
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="occ-starts" class="block text-sm font-medium text-slate-900 dark:text-slate-100">{{ __('Nova data e início') }} <span class="text-red-600">*</span></label>
                    <input id="occ-starts" type="datetime-local" wire:model="starts_at" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-base dark:border-slate-700 dark:bg-slate-950" />
                    @error('starts_at') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="occ-ends" class="block text-sm font-medium text-slate-900 dark:text-slate-100">{{ __('Fim') }} <span class="text-red-600">*</span></label>
                    <input id="occ-ends" type="datetime-local" wire:model="ends_at" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-base dark:border-slate-700 dark:bg-slate-950" />
                    @error('ends_at') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <x-input-label for="occ-location" :value="__('Local')" />
                <x-nexus.searchable-select
                    id="occ-location"
                    wire:model="location_id"
                    class="mt-1"
                    search-placeholder="{{ __('Buscar local...') }}"
                    :options="collect([['value' => '', 'label' => __('Sem local')]])->merge($locations->map(fn ($l) => ['value' => $l->id, 'label' => $l->name]))"
                />
                @error('location_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        @endunless

        <div>
            <label for="occ-reason" class="block text-sm font-medium text-slate-900 dark:text-slate-100">{{ __('Motivo') }} <span class="text-red-600">*</span></label>
            <textarea id="occ-reason" wire:model="reason" rows="3" placeholder="{{ __('Ex.: antecipado por decisão da reunião ministerial de novembro') }}" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-base dark:border-slate-700 dark:bg-slate-950"></textarea>
            <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">{{ __('Fica no histórico desta data, com o seu nome.') }}</p>
            @error('reason') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="flex flex-col gap-2 border-t border-slate-200 px-4 py-4 dark:border-slate-700">
        <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
            @if ($occurrenceIsException)
                <button type="button" wire:click="restoreOccurrence" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-100 dark:hover:bg-slate-800">
                    {{ __('Voltar à data da série') }}
                </button>
            @endif
            @unless ($occurrenceCancelled)
                <button type="button" wire:click="cancelOccurrence" wire:confirm="{{ __('Cancelar só esta data? As outras datas da série continuam.') }}" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-red-200 px-4 text-sm font-semibold text-red-600 hover:bg-red-50 dark:border-red-900 dark:text-red-400">
                    {{ __('Cancelar só esta data') }}
                </button>
                <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">
                    {{ __('Guardar esta data') }}
                </button>
            @endunless
        </div>
        <a href="{{ $this->fullEditorUrl() }}" wire:navigate class="inline-flex min-h-11 items-center justify-center text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300">
            {{ __('Editar toda a série') }}
        </a>
    </div>
</form>
