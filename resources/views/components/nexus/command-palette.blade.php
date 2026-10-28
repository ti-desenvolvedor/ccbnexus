@php
    $commands = \App\Support\NexusShellCommands::forUser(auth()->user());
@endphp

<div
    x-data="nexusCommandPalette(@js($commands))"
    x-on:keydown.window="onGlobalKey($event)"
    x-cloak
>
    <template x-if="open">
    <div
        class="fixed inset-0 z-[80] flex items-start justify-center bg-slate-950/50 px-4 pt-[12vh]"
        @click.self="close()"
        @keydown.escape.window="if (!$store.nexusDialog?.open) close()"
    >
        <div
            class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('Paleta de comandos') }}"
        >
            <div class="border-b border-slate-100 p-3 dark:border-slate-800">
                <input
                    x-ref="input"
                    type="search"
                    x-model="query"
                    @keydown.arrow-down.prevent="move(1)"
                    @keydown.arrow-up.prevent="move(-1)"
                    @keydown.enter.prevent="activate()"
                    class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-base dark:border-slate-700 dark:bg-slate-950"
                    aria-label="{{ __('Buscar páginas e ações') }}"
                    placeholder="{{ __('Ir para… (Ctrl+K)') }}"
                />
            </div>
            <ul class="max-h-72 overflow-y-auto py-1">
                <template x-for="(cmd, idx) in filtered" :key="cmd.id">
                    <li>
                        <a
                            :href="cmd.href"
                            wire:navigate
                            class="flex items-center justify-between px-4 py-2.5 text-sm"
                            :class="idx === active ? 'bg-primary-600 text-white' : 'text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800'"
                            @mouseenter="active = idx"
                            @click="close()"
                        >
                            <span x-text="cmd.label"></span>
                        </a>
                    </li>
                </template>
                <li x-show="filtered.length === 0" class="px-4 py-6 text-center text-xs text-slate-500">{{ __('Nenhum comando') }}</li>
            </ul>
            <div class="border-t border-slate-100 px-3 py-2 text-[10px] text-slate-400 dark:border-slate-800">
                {{ __('Atalhos: g d/e/r/u · n e/r · ? · Esc') }}
            </div>
        </div>
    </div>
    </template>

    <template x-if="cheatsheet">
        <div class="fixed bottom-4 right-4 z-[70] max-w-xs rounded-xl border border-slate-200 bg-white p-4 text-xs shadow-xl dark:border-slate-700 dark:bg-slate-900" role="dialog" aria-label="{{ __('Atalhos de teclado') }}">
            <div class="mb-2 font-semibold text-slate-800 dark:text-slate-100">{{ __('Atalhos') }}</div>
            <ul class="space-y-1 text-slate-600 dark:text-slate-300">
                <li><kbd class="rounded border px-1">Ctrl+K</kbd> / <kbd class="rounded border px-1">/</kbd> — {{ __('Paleta') }}</li>
                <li><kbd class="rounded border px-1">g</kbd> + <kbd class="rounded border px-1">d/e/r/u</kbd> — {{ __('Ir para') }}</li>
                <li><kbd class="rounded border px-1">n</kbd> + <kbd class="rounded border px-1">e/r</kbd> — {{ __('Novo') }}</li>
                <li><kbd class="rounded border px-1">?</kbd> — {{ __('Esta ajuda') }}</li>
            </ul>
            <button type="button" class="mt-3 min-h-11 w-full rounded-lg border text-sm" @click="cheatsheet = false">{{ __('Fechar') }}</button>
        </div>
    </template>
</div>
