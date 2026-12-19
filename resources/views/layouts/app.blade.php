<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-palette="blue">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name') }}</title>
        <x-favicon />

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('styles')
    </head>
    <body
        class="font-sans antialiased bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100"
        x-data
        x-init="$store.nexus.boot(@js([
            'org' => request()->routeIs(['organization.*', 'access.requests.*', 'users.*']),
            'ops' => request()->routeIs('infrastructure.*'),
            'agenda' => request()->routeIs(['agenda.*', 'reports.*']),
            'secretaria' => request()->routeIs('secretaria.*'),
            'facilitator' => request()->routeIs(['access.requests.*', 'agenda.approvals.*', 'facilitator.*', 'infrastructure.room-reservations.*']),
            'theme' => auth()->user()?->resolvedUiTheme(),
            'palette' => auth()->user()?->resolvedUiPalette(),
            'palettes' => \App\Support\NexusUi::paletteKeys(),
            'sidebar' => auth()->user()?->resolvedUiSidebar(),
            'pinnedPages' => auth()->user()?->pinnedPages() ?? [],
            'jumpCommands' => \App\Support\NexusShellCommands::forUser(auth()->user()),
        ]))"
        x-on:sidebar-density-updated.window="if ($event.detail && $event.detail.density) { $store.nexus.applySidebarDensity($event.detail.density) }"
    >
        <div class="min-h-screen">
            <!-- Mobile sidebar overlay -->
            <div
                x-cloak
                x-show="$store.nexus.sidebarOpen"
                x-transition.opacity
                class="fixed inset-0 z-40 bg-slate-950/60 lg:hidden"
                @click="$store.nexus.closeSidebar()"
            ></div>

            <!-- Sidebar -->
            <aside
                @keydown.escape.window="$store.nexus.sidebarOpen && $store.nexus.closeSidebar()"
                class="nexus-sidebar fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col border-r border-slate-200/80 bg-white/90 backdrop-blur dark:border-slate-800/80 dark:bg-slate-950/70 lg:translate-x-0"
                :class="{
                    '-translate-x-full': !$store.nexus.sidebarOpen,
                    'translate-x-0': $store.nexus.sidebarOpen,
                    'is-rail': $store.nexus.isSidebarRail(),
                    'is-peek': $store.nexus.sidebarDensity === 'icons' && $store.nexus.sidebarPeek,
                }"
                @mouseenter="$store.nexus.armSidebarPeek()"
                @mouseleave="$store.nexus.releaseSidebarPeek()"
                @focusin="$store.nexus.armSidebarPeek()"
                @focusout="if (!$el.contains($event.relatedTarget)) { $store.nexus.releaseSidebarPeek() }"
                style="background-color: rgb(var(--sidebar-bg) / 0.92); border-color: rgb(var(--sidebar-border) / 1); color: rgb(var(--sidebar-text) / 1);"
            >
                <x-nexus.sidebar />
            </aside>

            <!-- Main -->
            <div class="nexus-main min-h-screen min-w-0 transition-[padding] duration-200 lg:pl-72" :class="{ 'is-rail-layout': $store.nexus.sidebarDensity === 'icons' }">
                <!-- Topbar -->
                <header
                    class="max-md:contents md:sticky md:top-0 md:z-30 md:border-b md:backdrop-blur"
                    style="background-color: rgb(var(--topbar-bg) / 0.80); border-color: rgb(var(--topbar-border) / 0.80); color: rgb(var(--topbar-text) / 1);"
                >
                    <x-nexus.impersonation-banner />
                    <div class="mx-auto flex h-16 w-full max-w-full items-center gap-1 px-2 max-md:sticky max-md:top-0 max-md:z-30 max-md:border-b max-md:border-[rgb(var(--topbar-border)/0.8)] max-md:bg-[rgb(var(--topbar-bg)/0.94)] max-md:text-[rgb(var(--topbar-text)/1)] max-md:backdrop-blur sm:gap-3 sm:px-6 lg:px-8">
                        <button
                            type="button"
                            class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-[rgb(var(--topbar-text)/1)] hover:bg-[rgb(var(--topbar-muted)/0.14)] lg:hidden"
                            @click="$store.nexus.toggleSidebar()"
                            data-tour="menu-toggle"
                            aria-label="{{ __('Abrir menu') }}"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <path stroke-width="2" stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        <button
                            type="button"
                            class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-[rgb(var(--topbar-text)/1)] hover:bg-[rgb(var(--topbar-muted)/0.14)] md:hidden"
                            data-tour="search"
                            aria-label="{{ __('Buscar páginas e ações') }}"
                            onclick="window.dispatchEvent(new KeyboardEvent('keydown', { key: 'k', ctrlKey: true, bubbles: true }))"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M21 21l-4.3-4.3M11 18a7 7 0 100-14 7 7 0 000 14z" /></svg>
                        </button>

                        <div class="hidden min-w-0 flex-1 md:block" data-tour="search">
                            <button
                                type="button"
                                class="flex min-h-11 w-full items-center gap-2 rounded-xl border px-3 py-2 text-left text-sm shadow-sm"
                                style="border-color: rgb(var(--topbar-border) / 0.90); background-color: rgb(var(--topbar-bg) / 0.65); color: rgb(var(--topbar-muted) / 1);"
                                aria-label="{{ __('Buscar páginas e ações') }}"
                                onclick="window.dispatchEvent(new KeyboardEvent('keydown', { key: 'k', ctrlKey: true, bubbles: true }))"
                            >
                                <svg class="h-5 w-5 shrink-0 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-width="2" stroke-linecap="round" d="M21 21l-4.3-4.3M11 18a7 7 0 100-14 7 7 0 000 14z" /></svg>
                                <span class="truncate">{{ __('Buscar ou comando…') }}</span>
                                <kbd class="ml-auto hidden rounded border px-1.5 py-0.5 text-[10px] font-semibold lg:inline" style="border-color: rgb(var(--topbar-border) / 0.9);">Ctrl+K</kbd>
                            </button>
                        </div>

                        <div class="ml-auto flex items-center gap-0.5 sm:gap-2">
                            @auth
                                @php
                                    $chromePageTitle = isset($header)
                                        ? trim(preg_replace('/\s+/u', ' ', strip_tags($header->toHtml())))
                                        : '';
                                    if ($chromePageTitle === '') {
                                        $chromePageTitle = __('Página');
                                    }
                                @endphp
                                <div
                                    id="nexusCurrentScreen"
                                    class="hidden"
                                    aria-hidden="true"
                                    data-title="{{ $chromePageTitle }}"
                                    data-url="{{ \App\Support\InternalUrl::fromRequest() }}"
                                    data-route="{{ request()->route()?->getName() ?? '' }}"
                                ></div>
                                <div class="flex items-center gap-0.5 sm:gap-2" data-tour="shortcuts">
                                    <x-nexus.pin-page :title="$chromePageTitle" />
                                    <x-nexus.chrome-nav />
                                </div>
                            @endauth

                            <div class="relative" x-data="{ open: false }" data-tour="appearance">
                                <button
                                    type="button"
                                    class="inline-flex min-h-11 min-w-11 items-center justify-center gap-1.5 rounded-xl border px-2.5 text-sm font-semibold text-[rgb(var(--topbar-text)_/_1)] hover:bg-[rgb(var(--topbar-muted)_/_0.12)] sm:min-w-0 sm:px-3"
                                    style="border-color: rgb(var(--topbar-border) / 0.90); background-color: rgb(var(--topbar-bg) / 0.55);"
                                    @click="open = !open"
                                    :aria-expanded="open"
                                    aria-haspopup="true"
                                    aria-label="{{ __('Aparência') }}"
                                >
                                    <svg class="h-5 w-5 shrink-0 opacity-90 sm:h-4 sm:w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-width="2" stroke-linecap="round" d="M12 3a6 6 0 100 12 6 6 0 000-12z" />
                                        <path stroke-width="2" stroke-linecap="round" d="M12 3v2M12 19v2M4.2 4.2l1.4 1.4M18.4 18.4l1.4 1.4M3 12h2M19 12h2" />
                                    </svg>
                                    <span class="sr-only sm:not-sr-only sm:inline sm:max-w-[7rem] sm:truncate">{{ __('Aparência') }}</span>
                                    <svg class="hidden h-3.5 w-3.5 shrink-0 opacity-70 transition sm:inline" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-width="2" stroke-linecap="round" d="M6 9l6 6 6-6" />
                                    </svg>
                                </button>
                                <div
                                    x-cloak
                                    x-show="open"
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="-translate-y-1 opacity-0"
                                    x-transition:enter-end="translate-y-0 opacity-100"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="translate-y-0 opacity-100"
                                    x-transition:leave-end="-translate-y-1 opacity-0"
                                    @click.outside="open = false"
                                    @keydown.escape.window="open = false"
                                    class="absolute right-0 z-[60] mt-2 w-[min(20rem,calc(100vw-1rem))] origin-top-right overflow-hidden rounded-xl border shadow-xl ring-1 ring-black/5 dark:ring-white/10 max-sm:fixed max-sm:left-2 max-sm:right-2 max-sm:top-16 max-sm:mt-0 max-sm:w-auto max-sm:origin-top"
                                    style="border-color: rgb(var(--topbar-border) / 0.92); background-color: rgb(var(--topbar-bg) / 1); color: rgb(var(--topbar-text) / 1);"
                                    role="menu"
                                >
                                    <div class="max-h-[min(28rem,calc(100dvh-5rem))] overflow-y-auto overscroll-contain p-3">
                                        <div class="px-1 pb-2 text-xs font-semibold uppercase tracking-wide" style="color: rgb(var(--topbar-muted) / 1);">{{ __('Tema') }}</div>
                                        <div class="flex gap-1 rounded-xl border p-1" style="border-color: rgb(var(--topbar-border) / 0.85); background-color: rgb(var(--topbar-bg) / 0.5);">
                                            <button
                                                type="button"
                                                role="menuitem"
                                                class="min-h-11 flex-1 rounded-lg px-3 py-2.5 text-center text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 focus-visible:ring-offset-[rgb(var(--topbar-bg)_/_1)] dark:focus-visible:ring-offset-slate-900"
                                                :class="$store.nexus.theme === 'light' ? 'bg-primary-600 text-white shadow-sm' : 'text-[rgb(var(--topbar-text)_/_1)] hover:bg-[rgb(var(--topbar-muted)_/_0.14)]'"
                                                @click="$store.nexus.setTheme('light'); open = false"
                                            >{{ __('Claro') }}</button>
                                            <button
                                                type="button"
                                                role="menuitem"
                                                class="min-h-11 flex-1 rounded-lg px-3 py-2.5 text-center text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 focus-visible:ring-offset-[rgb(var(--topbar-bg)_/_1)] dark:focus-visible:ring-offset-slate-900"
                                                :class="$store.nexus.theme === 'dark' ? 'bg-primary-600 text-white shadow-sm' : 'text-[rgb(var(--topbar-text)_/_1)] hover:bg-[rgb(var(--topbar-muted)_/_0.14)]'"
                                                @click="$store.nexus.setTheme('dark'); open = false"
                                            >{{ __('Escuro') }}</button>
                                        </div>
                                        <div class="my-3 border-t" style="border-color: rgb(var(--topbar-border) / 0.65);"></div>
                                        <div class="px-1 pb-2 text-xs font-semibold uppercase tracking-wide" style="color: rgb(var(--topbar-muted) / 1);">{{ __('Cor primária') }}</div>
                                        <x-nexus.palette-picker class="max-h-72 overflow-y-auto pr-0.5 max-sm:grid-cols-1 sm:max-h-72" />
                                    </div>
                                </div>
                            </div>

                            <button
                                type="button"
                                class="hidden min-h-11 min-w-11 items-center justify-center rounded-lg text-[rgb(var(--topbar-text)/1)] hover:bg-[rgb(var(--topbar-muted)/0.14)] sm:inline-flex"
                                @click="$store.nexus.toggleTheme()"
                                :aria-label="$store.nexus.theme === 'dark' ? 'Usar tema claro' : 'Usar tema escuro'"
                            >
                                <svg x-show="$store.nexus.theme !== 'dark'" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                    <path stroke-width="2" stroke-linecap="round" d="M12 3v2M12 19v2M4.2 4.2l1.4 1.4M18.4 18.4l1.4 1.4M3 12h2M19 12h2M4.2 19.8l1.4-1.4M18.4 5.6l1.4-1.4" />
                                    <path stroke-width="2" stroke-linecap="round" d="M12 8a4 4 0 100 8 4 4 0 000-8z" />
                                </svg>
                                <svg x-show="$store.nexus.theme === 'dark'" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                    <path stroke-width="2" stroke-linecap="round" d="M21 14.3A8.5 8.5 0 0110.2 3.7 6.7 6.7 0 0012 21a8.5 8.5 0 009-6.7z" />
                                </svg>
                            </button>

                            <button
                                type="button"
                                data-tour="help"
                                class="hidden min-h-11 min-w-11 items-center justify-center rounded-lg text-[rgb(var(--topbar-text)/1)] hover:bg-[rgb(var(--topbar-muted)/0.14)] sm:inline-flex"
                                x-on:click="window.dispatchEvent(new CustomEvent('nexus-tutorials-open'))"
                                aria-label="{{ __('Ajuda e tutoriais') }}"
                                title="{{ __('Ajuda e tutoriais') }}"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" stroke-width="2" />
                                    <path stroke-width="2" stroke-linecap="round" d="M9.5 9.5a2.5 2.5 0 114 2c-.9.6-1.5 1.1-1.5 2.2M12 17h.01" />
                                </svg>
                            </button>

                            <div data-tour="notifications">
                                <x-nexus.notifications-menu />
                            </div>

                            <div class="relative" x-data="{ open:false }" data-tour="account">
                                <button
                                    type="button"
                                    class="inline-flex min-h-11 items-center gap-2 rounded-xl border px-2 text-sm hover:bg-[rgb(var(--topbar-muted)/0.10)]"
                                    style="border-color: rgb(var(--topbar-border) / 0.90); background-color: rgb(var(--topbar-bg) / 0.55); color: rgb(var(--topbar-text) / 1);"
                                    @click="open=!open"
                                    aria-label="{{ __('Conta de :name', ['name' => auth()->user()->name]) }}"
                                    :aria-expanded="open"
                                    aria-haspopup="menu"
                                >
                                    <span
                                        class="relative grid h-8 w-8 shrink-0 place-items-center overflow-hidden rounded-full bg-primary-600 text-xs font-bold text-white ring-1 ring-[rgb(var(--topbar-border)/0.5)]"
                                        x-data="{ url: @js(auth()->user()?->profilePhotoUrl()), initials: @js(auth()->user()?->profileInitials() ?? 'U') }"
                                        @profile-photo-updated.window="url = ($event.detail && $event.detail.url !== undefined) ? $event.detail.url : ($event.detail[0] ?? null)"
                                    >
                                        <img x-show="url" x-bind:src="url" alt="" class="absolute inset-0 h-full w-full object-cover" x-cloak />
                                        <span x-show="!url" x-text="initials" x-cloak></span>
                                    </span>
                                    <span class="hidden max-w-[10rem] truncate sm:block">{{ auth()->user()->name }}</span>
                                    <svg class="h-4 w-4" style="color: rgb(var(--topbar-muted) / 1);" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                        <path stroke-width="2" stroke-linecap="round" d="M6 9l6 6 6-6" />
                                    </svg>
                                </button>
                                <div
                                    x-cloak
                                    x-show="open"
                                    @click.outside="open=false"
                                    @keydown.escape.window="open=false"
                                    class="absolute right-0 z-[60] mt-2 w-56 rounded-xl border py-1 text-sm shadow-lg"
                                    style="border-color: rgb(var(--topbar-border) / 0.90); background-color: rgb(var(--topbar-bg) / 1); color: rgb(var(--topbar-text) / 1);"
                                    role="menu"
                                >
                                    <a href="{{ route('profile') }}" wire:navigate @click="open=false" class="flex min-h-11 items-center px-3 hover:bg-[rgb(var(--topbar-muted)/0.10)]" role="menuitem">{{ __('Perfil') }}</a>
                                    <button type="button" @click="open=false; $nextTick(() => window.dispatchEvent(new CustomEvent('nexus-tutorials-open')))" class="flex min-h-11 w-full items-center px-3 text-left hover:bg-[rgb(var(--topbar-muted)/0.10)]" role="menuitem">{{ __('Tutoriais e ajuda') }}</button>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="flex min-h-11 w-full items-center px-3 text-left hover:bg-[rgb(var(--topbar-muted)/0.10)]">{{ __('Sair') }}</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    @auth
                        <div class="border-t px-4 py-2 sm:px-6 lg:px-8" style="border-color: rgb(var(--topbar-border) / 0.80); background-color: rgb(var(--topbar-bg) / 0.55);">
                            <div class="mx-auto w-full max-w-full" data-tour="context">
                                <livewire:context.organizational-context-selector :compact="true" />
                            </div>
                        </div>
                    @endauth

                    @isset($header)
                        <div class="border-t px-4 py-4 sm:px-6 lg:px-8" style="border-color: rgb(var(--topbar-border) / 0.80); background-color: rgb(var(--topbar-bg) / 0.55); color: rgb(var(--topbar-text) / 1);">
                            <div class="mx-auto w-full max-w-full">
                                {{ $header }}
                            </div>
                        </div>
                    @endisset
                </header>

                <main class="mx-auto w-full max-w-full px-4 py-8 sm:px-6 lg:px-8">
                    @if (session('status') && session('status') !== 'verification-link-sent')
                        <x-nexus.alert tone="success" class="mb-6">{{ session('status') }}</x-nexus.alert>
                        <div
                            class="hidden"
                            aria-hidden="true"
                            x-data
                            x-init="window.nexusToast(@js(session('status')), { tone: 'success' })"
                        ></div>
                    @endif
                    {{ $slot }}
                </main>

                <footer class="mx-auto w-full max-w-full px-4 pb-10 pt-6 text-center text-xs text-slate-600 dark:text-slate-300 sm:px-6 lg:px-8">
                    @php($inicio = 2026)
                    <p>© {{ now()->year > $inicio ? $inicio.'–'.now()->year : $inicio }} CCBNexus <span aria-hidden="true">|</span> Todos os direitos reservados. Desenvolvido por <a href="https://tinexus.com.br" target="_blank" rel="noopener" class="rounded font-semibold text-slate-800 underline underline-offset-2 hover:text-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-100 dark:hover:text-primary-300">Thomas Gonçalves</a></p>
                </footer>
            </div>
        </div>

        @auth
            <x-nexus.command-palette />
            <livewire:shell.welcome-tour />
        @endauth

        <x-nexus.dialog />
        <x-nexus.toast-stack />

        <style>
            [x-cloak] { display: none !important; }
            aside nav a,
            aside nav button { min-height: 2.75rem; }
        </style>
        @stack('scripts')
    </body>
</html>
