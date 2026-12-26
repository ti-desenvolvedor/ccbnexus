@php
    $trashIcon = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4h6v3"/></svg>';
    $trashIconLg = '<svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4h6v3"/></svg>';
    $closeIcon = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>';
@endphp
<x-modal name="agenda-report-delete" :show="$errors->has('deletion_reason')" focusable maxWidth="md">
    <form
        x-data="{ id: null, label: '', approved: false }"
        x-on:agenda-report-delete-target.window="id = $event.detail.id; label = $event.detail.label; approved = $event.detail.approved; $wire.deletion_reason = ''"
        x-on:submit.prevent="if (id) $wire.deleteReport(id)"
        x-on:agenda-report-deleted.window="$dispatch('close')"
        role="dialog"
        aria-modal="true"
        aria-labelledby="agenda-report-delete-title"
        class="bg-white dark:bg-slate-950"
    >
        <header class="flex items-center justify-between gap-3 border-b border-slate-200 bg-rose-50 px-4 py-4 dark:border-slate-800 dark:bg-rose-950/40">
            <h2 id="agenda-report-delete-title" class="text-base font-semibold text-slate-900 dark:text-slate-100">
                {{ __('Excluir a revisão') }} <span x-text="label"></span>
            </h2>
            <button type="button" x-on:click="$dispatch('close')" aria-label="{{ __('Fechar') }}" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-300 dark:hover:bg-slate-900">{!! $closeIcon !!}</button>
        </header>
        <div class="px-4 py-6">
            <div class="flex items-center gap-4">
                <span class="inline-flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-800 dark:bg-rose-950/40 dark:text-rose-200">{!! $trashIconLg !!}</span>
                <p class="min-w-0 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ __('A revisão sai da lista, do PDF e dos links públicos e vai para Revisões excluídas, com quem excluiu e quando. Um administrador pode restaurá-la depois, com conferências e situação.') }}</p>
            </div>
            <div x-show="approved">
                <x-nexus.alert tone="warning" class="mt-4">{{ __('Esta revisão já foi aprovada.') }}</x-nexus.alert>
                <label for="agenda-report-deletion-reason" class="mt-4 block text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Por que excluir') }}</label>
                <textarea id="agenda-report-deletion-reason" wire:model="deletion_reason" rows="3" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950"></textarea>
            </div>
            @error('deletion_reason')
                <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message>
            @enderror
        </div>
        <footer class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50 px-4 py-4 sm:flex-row sm:justify-end dark:border-slate-800 dark:bg-slate-900">
            <button type="button" x-on:click="$dispatch('close')" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100">{{ __('Cancelar') }}</button>
            <button type="submit" wire:loading.attr="disabled" wire:target="deleteReport" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">{!! $trashIcon !!} {{ __('Excluir revisão') }}</button>
        </footer>
    </form>
</x-modal>

<x-modal name="agenda-report-restore" focusable maxWidth="md">
    <form
        x-data="{ id: null, label: '' }"
        x-on:agenda-report-restore-target.window="id = $event.detail.id; label = $event.detail.label"
        x-on:submit.prevent="if (id) $wire.restoreReport(id)"
        x-on:agenda-report-restored.window="$dispatch('close')"
        role="dialog"
        aria-modal="true"
        aria-labelledby="agenda-report-restore-title"
        class="bg-white dark:bg-slate-950"
    >
        <header class="flex items-center justify-between gap-3 border-b border-slate-200 bg-emerald-50 px-4 py-4 dark:border-slate-800 dark:bg-emerald-950/40">
            <h2 id="agenda-report-restore-title" class="text-base font-semibold text-slate-900 dark:text-slate-100">
                {{ __('Restaurar a revisão') }} <span x-text="label"></span>?
            </h2>
            <button type="button" x-on:click="$dispatch('close')" aria-label="{{ __('Fechar') }}" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-300 dark:hover:bg-slate-900">{!! $closeIcon !!}</button>
        </header>
        <p class="px-4 py-6 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ __('A revisão volta para a lista como estava quando foi excluída, com conferências e situação. O histórico guarda quem restaurou.') }}</p>
        <footer class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50 px-4 py-4 sm:flex-row sm:justify-end dark:border-slate-800 dark:bg-slate-900">
            <button type="button" x-on:click="$dispatch('close')" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100">{{ __('Cancelar') }}</button>
            <button type="submit" wire:loading.attr="disabled" wire:target="restoreReport" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">{{ __('Restaurar revisão') }}</button>
        </footer>
    </form>
</x-modal>
