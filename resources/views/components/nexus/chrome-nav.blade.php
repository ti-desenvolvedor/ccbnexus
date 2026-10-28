@php
    $home = route('dashboard');
@endphp

{{-- Páginas fixadas --}}
<div
    class="relative"
    x-data="{ openPinned: false }"
    @keydown.escape.window="openPinned = false"
    x-show="$store.nexus.pinnedPages.length > 0"
    x-cloak
>
    <button
        type="button"
        @click="openPinned = !openPinned"
        class="relative inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-[rgb(var(--topbar-text)/1)] hover:bg-[rgb(var(--topbar-muted)/0.14)]"
        title="{{ __('Páginas fixadas') }}"
        aria-label="{{ __('Páginas fixadas') }}"
        x-bind:aria-expanded="openPinned"
    >
        <svg class="h-5 w-5 text-amber-500" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.006 5.404.434c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.434 2.082-5.005Z" clip-rule="evenodd" />
        </svg>
        <span class="absolute end-0 top-0 flex h-4 min-w-4 translate-x-0.5 -translate-y-0.5 items-center justify-center rounded-full bg-amber-500 px-1 text-[0.65rem] font-bold leading-none text-white" x-text="$store.nexus.pinnedPages.length"></span>
    </button>
    <div
        x-show="openPinned"
        @click.outside="openPinned = false"
        x-cloak
        class="absolute end-0 z-[60] mt-2 w-72 overflow-hidden rounded-xl border py-2 shadow-xl"
        style="border-color: rgb(var(--topbar-border) / 0.90); background-color: rgb(var(--topbar-bg) / 1); color: rgb(var(--topbar-text) / 1);"
        role="menu"
        aria-label="{{ __('Páginas fixadas') }}"
    >
        <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wide" style="color: rgb(var(--topbar-muted) / 1);">{{ __('Fixadas') }}</p>
        <div class="max-h-[60vh] overflow-auto px-2">
            <template x-for="(page, idx) in $store.nexus.pinnedPages" :key="page.route + ':' + idx">
                <a
                    :href="page.url"
                    wire:navigate
                    @click="openPinned = false"
                    class="block truncate rounded-xl px-3 py-2.5 text-sm hover:bg-[rgb(var(--topbar-muted)/0.12)]"
                    role="menuitem"
                    x-text="page.label"
                ></a>
            </template>
        </div>
    </div>
</div>

{{-- Atalhos --}}
<div
    class="relative"
    x-data="{ openShortcuts: false }"
    @keydown.escape.window="openShortcuts = false"
>
    <button
        type="button"
        @click="openShortcuts = !openShortcuts"
        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-[rgb(var(--topbar-text)/1)] hover:bg-[rgb(var(--topbar-muted)/0.14)]"
        title="{{ __('Atalhos') }}"
        aria-label="{{ __('Atalhos') }}"
        x-bind:aria-expanded="openShortcuts"
    >
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
        </svg>
    </button>
    <div
        x-show="openShortcuts"
        @click.outside="openShortcuts = false"
        x-cloak
        class="absolute end-0 z-[60] mt-2 w-[min(20rem,calc(100vw-1.5rem))] overflow-hidden rounded-xl border py-2 shadow-xl"
        style="border-color: rgb(var(--topbar-border) / 0.90); background-color: rgb(var(--topbar-bg) / 1); color: rgb(var(--topbar-text) / 1);"
        role="menu"
        aria-label="{{ __('Atalhos') }}"
    >
        <div class="px-2 pb-1">
            <a
                href="{{ $home }}"
                wire:navigate
                @click="openShortcuts = false"
                class="flex min-h-11 items-center gap-2 rounded-xl bg-primary-600/10 px-3 py-2.5 text-sm font-semibold text-primary-700 hover:bg-primary-600/15 dark:text-primary-300"
                role="menuitem"
            >
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                </svg>
                {{ __('Painel') }}
                <kbd class="ms-auto rounded-md border px-1.5 py-0.5 font-mono text-[0.65rem] font-normal" style="border-color: rgb(var(--topbar-border) / 0.9); color: rgb(var(--topbar-muted) / 1);">g d</kbd>
            </a>
        </div>
        <div class="my-1 border-t" style="border-color: rgb(var(--topbar-border) / 0.65);"></div>
        <p class="px-3 pb-1 text-xs font-semibold uppercase tracking-wide" style="color: rgb(var(--topbar-muted) / 1);">{{ __('Ir para') }}</p>
        <div class="max-h-[min(50vh,20rem)] overflow-auto px-2">
            <template x-for="(cmd, idx) in $store.nexus.jumpCommands" :key="cmd.href + ':' + idx">
                <a
                    :href="cmd.href"
                    wire:navigate
                    @click="openShortcuts = false"
                    class="flex min-h-11 items-center justify-between gap-2 rounded-xl px-3 py-2 text-sm hover:bg-[rgb(var(--topbar-muted)/0.12)]"
                    role="menuitem"
                >
                    <span class="min-w-0 truncate" x-text="cmd.label"></span>
                    <kbd
                        x-show="cmd.keys"
                        class="shrink-0 rounded-md border px-1.5 py-0.5 font-mono text-[0.65rem]"
                        style="border-color: rgb(var(--topbar-border) / 0.9); color: rgb(var(--topbar-muted) / 1);"
                        x-text="$store.nexus.formatGoKeys(cmd.keys)"
                    ></kbd>
                </a>
            </template>
        </div>
        <div class="mt-1 border-t px-3 pt-2 text-xs" style="border-color: rgb(var(--topbar-border) / 0.65); color: rgb(var(--topbar-muted) / 1);">
            {{ __('Teclas: g + letra · Buscar: Ctrl/⌘+K · Ajuda: ?') }}
        </div>
    </div>
</div>

{{-- Telas recentes --}}
<div
    class="relative"
    x-data="{ openRecent: false }"
    @keydown.escape.window="openRecent = false"
>
    <button
        type="button"
        @click="openRecent = !openRecent"
        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-[rgb(var(--topbar-text)/1)] hover:bg-[rgb(var(--topbar-muted)/0.14)]"
        title="{{ __('Telas recentes') }}"
        aria-label="{{ __('Telas recentes') }}"
        x-bind:aria-expanded="openRecent"
    >
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
    </button>
    <div
        x-show="openRecent"
        @click.outside="openRecent = false"
        x-cloak
        class="absolute end-0 z-[60] mt-2 w-72 overflow-hidden rounded-xl border py-2 shadow-xl"
        style="border-color: rgb(var(--topbar-border) / 0.90); background-color: rgb(var(--topbar-bg) / 1); color: rgb(var(--topbar-text) / 1);"
        role="menu"
        aria-label="{{ __('Telas recentes') }}"
    >
        <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wide" style="color: rgb(var(--topbar-muted) / 1);">{{ __('Telas recentes') }}</p>
        <template x-if="$store.nexus.recentScreens.length === 0">
            <p class="px-3 py-4 text-sm" style="color: rgb(var(--topbar-muted) / 1);">{{ __('Nenhuma tela recente ainda.') }}</p>
        </template>
        <div class="max-h-[60vh] overflow-auto px-2">
            <template x-for="(screen, idx) in $store.nexus.recentScreens" :key="screen.url + ':' + idx">
                <a
                    :href="screen.url"
                    wire:navigate
                    @click="openRecent = false"
                    class="flex min-h-11 items-center gap-2 rounded-xl px-3 py-2 text-sm hover:bg-[rgb(var(--topbar-muted)/0.12)]"
                    role="menuitem"
                >
                    <svg class="h-4 w-4 shrink-0 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <span class="min-w-0 flex-1 truncate" x-text="screen.title"></span>
                </a>
            </template>
        </div>
    </div>
</div>
