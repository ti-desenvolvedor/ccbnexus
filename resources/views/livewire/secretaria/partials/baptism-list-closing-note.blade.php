<p class="text-sm font-semibold text-slate-800 dark:text-slate-100" id="closing-note-label">{{ __('Texto da coleta única (fim do boletim)') }}</p>
@if ($editingClosingNote && ($canMaintain ?? false))
    <form wire:submit="saveClosingNote" class="mt-2 space-y-2">
        <textarea id="closing-note" wire:model="closingNote" rows="3" maxlength="{{ \App\Services\BaptismListClosingNote::MAX_LENGTH }}" aria-labelledby="closing-note-label" @error('closingNote') aria-invalid="true" aria-describedby="closing-note-error" @enderror class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950"></textarea>
        @error('closingNote')
            <p id="closing-note-error" class="text-sm text-red-600">{{ $message }}</p>
        @enderror
        <p class="text-sm text-slate-600 dark:text-slate-300">{{ __('Vale só para esta lista e passa para as próximas revisões. Sai no PDF, no PDF Destaque e no Word. Deixe vazio para usar o texto padrão, que começa por «Nas demais datas» só quando há coleta especial na lista.') }}</p>
        <div class="flex flex-wrap gap-2">
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">{{ __('Salvar texto') }}</button>
            <button type="button" wire:click="cancelClosingNote" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700">{{ __('Cancelar') }}</button>
            @if ($closingNoteCustom)
                <button type="button" wire:click="restoreClosingNote" wire:confirm="{{ __('Voltar ao texto padrão? O texto editado desta lista será substituído pelo padrão.') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700">{{ __('Voltar ao texto padrão') }}</button>
            @endif
        </div>
    </form>
@else
    <p class="mt-1 text-sm leading-relaxed text-slate-900 dark:text-slate-100">{{ $closingNoteText }}</p>
    @if ($canMaintain ?? false)
        <button type="button" wire:click="editClosingNote" class="mt-2 inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700">{{ __('Editar texto') }}</button>
    @endif
@endif
