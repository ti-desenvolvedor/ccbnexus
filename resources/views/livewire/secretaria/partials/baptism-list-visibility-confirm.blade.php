<div
    x-data="{ method: null, args: [], hide: true, kind: 'item', label: '' }"
    x-on:baptism-visibility.window="
        method = $event.detail.method;
        args = $event.detail.args ?? [];
        hide = $event.detail.hide;
        kind = $event.detail.kind ?? 'item';
        label = $event.detail.label ?? '';
        $dispatch('open-modal', 'baptism-visibility')
    "
>
    <x-modal name="baptism-visibility" focusable maxWidth="md">
        <div role="dialog" aria-modal="true" aria-labelledby="baptism-visibility-title" class="bg-white dark:bg-slate-950">
            <header
                class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-4 dark:border-slate-800"
                :class="hide ? 'bg-red-50 dark:bg-red-950/40' : 'bg-emerald-50 dark:bg-emerald-950/40'"
            >
                <h2 id="baptism-visibility-title" class="text-base font-semibold text-slate-900 dark:text-slate-100"
                    x-text="hide
                        ? (kind === 'section' ? @js(__('Ocultar esta secção?')) : @js(__('Ocultar este item?')))
                        : (kind === 'section' ? @js(__('Mostrar esta secção?')) : (kind === 'all' ? @js(__('Mostrar todos os itens ocultos desta secção?')) : @js(__('Mostrar este item?'))))"
                ></h2>
                <button type="button" x-on:click="$dispatch('close')" aria-label="{{ __('Fechar') }}" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-300 dark:hover:bg-slate-900">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </header>
            <div class="flex flex-col items-start gap-4 px-4 py-6 sm:flex-row sm:items-center">
                <span
                    class="inline-flex h-16 w-16 shrink-0 items-center justify-center rounded-full"
                    :class="hide ? 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-200' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-100'"
                >
                    <x-nexus.glyph name="eye-off" class="h-8 w-8" x-show="hide" />
                    <x-nexus.glyph name="eye" class="h-8 w-8" x-show="! hide" />
                </span>
                <div class="min-w-0 space-y-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    <p x-show="label !== ''" x-text="label" class="font-semibold text-slate-900 dark:text-slate-100"></p>
                    <p x-show="hide">{{ __('Sai da visualização, do PDF e do Word. Pode mostrar de novo depois.') }}</p>
                    <p x-show="! hide">{{ __('Volta a entrar na visualização, no PDF e no Word.') }}</p>
                </div>
            </div>
            <footer class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50 px-4 py-4 sm:flex-row sm:justify-end dark:border-slate-800 dark:bg-slate-900">
                <button type="button" x-on:click="$dispatch('close')" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100">{{ __('Cancelar') }}</button>
                <button
                    type="button"
                    data-baptism-visibility-confirm
                    x-on:click="if (method) { $wire.call(method, ...args) } $dispatch('close')"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2"
                    :class="hide ? 'bg-red-600 hover:bg-red-700 focus-visible:ring-red-500' : 'bg-primary-600 hover:bg-primary-700 focus-visible:ring-primary-500'"
                >
                    <span x-text="hide ? @js(__('Ocultar')) : @js(__('Mostrar'))"></span>
                </button>
            </footer>
        </div>
    </x-modal>
</div>
