<div
    data-nexus-tours='@json(array_column($tutorials, 'id'))'
    x-data="{ open: @js($autoStart), center: false }"
    x-on:nexus-tour-welcome.window="center = false; open = true"
    x-on:nexus-tutorials-open.window="open = false; center = true"
    x-init="
        const params = new URLSearchParams(window.location.search);
        const tour = params.get('tour');
        const wantsCenter = params.get('tutoriais') === '1';
        if (tour || wantsCenter) {
            params.delete('tour');
            params.delete('tutoriais');
            const query = params.toString();
            history.replaceState(history.state, '', window.location.pathname + (query ? '?' + query : ''));
            open = false;
            center = wantsCenter && ! tour;
            if (tour) {
                setTimeout(() => window.nexusStartTour?.(tour === '1' ? 'panel' : tour), 150);
            }
        }
    "
>
    <template x-if="open">
        <div class="fixed inset-0 z-[120] flex items-end justify-center sm:items-center sm:p-6" role="dialog" aria-modal="true" aria-labelledby="welcome-tour-title"
             x-init="$nextTick(() => $refs.start?.focus())"
             x-on:keydown.escape.window.prevent="open = false; $wire.finish('skipped')">
            <div class="absolute inset-0 bg-slate-950/65 backdrop-blur-[3px]"></div>

            <div class="import-modal-panel relative max-h-[100dvh] w-full overflow-y-auto overscroll-contain rounded-t-2xl sm:max-h-[calc(100dvh-3rem)] bg-white text-slate-900 shadow-2xl shadow-slate-950/30 sm:max-w-xl sm:rounded-2xl dark:bg-slate-900 dark:text-slate-100">
                <div class="relative bg-primary-700 px-6 pb-6 pt-6 text-white">
                    <div class="flex items-center gap-2 text-sm font-semibold text-white/90">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-white text-[10px] font-bold tracking-tight text-primary-700" aria-hidden="true">CCB</span>
                        CCB Nexus
                    </div>

                    <div class="mt-5 grid h-36 grid-cols-[4.5rem_1fr] gap-2 rounded-xl bg-white/10 p-2 ring-1 ring-inset ring-white/20" aria-hidden="true">
                        <div class="space-y-1.5 rounded-lg bg-white/15 p-2">
                            <span class="block h-1.5 w-8 rounded-full bg-white/80"></span>
                            <span class="block h-1.5 w-10 rounded-full bg-white/40"></span>
                            <span class="welcome-map-pulse block h-1.5 w-9 rounded-full bg-amber-300"></span>
                            <span class="block h-1.5 w-7 rounded-full bg-white/40"></span>
                            <span class="block h-1.5 w-10 rounded-full bg-white/40"></span>
                            <span class="block h-1.5 w-8 rounded-full bg-white/40"></span>
                        </div>
                        <div class="flex min-w-0 flex-col gap-2">
                            <div class="flex items-center gap-1.5 rounded-lg bg-white/15 px-2 py-1.5">
                                <span class="h-1.5 flex-1 rounded-full bg-white/50"></span>
                                <span class="h-3 w-3 rounded-full bg-white/50"></span>
                                <span class="h-3 w-3 rounded-full bg-white/50"></span>
                                <span class="h-3 w-6 rounded-full bg-white/70"></span>
                            </div>
                            <div class="welcome-map-ring flex items-center gap-1.5 rounded-lg bg-white/25 px-2 py-1.5">
                                <span class="h-1.5 w-10 rounded-full bg-white"></span>
                                <span class="text-[9px] text-white/80">›</span>
                                <span class="h-1.5 w-12 rounded-full bg-white/80"></span>
                                <span class="text-[9px] text-white/80">›</span>
                                <span class="h-1.5 w-8 rounded-full bg-white/60"></span>
                            </div>
                            <div class="grid flex-1 grid-cols-3 gap-1.5">
                                <span class="rounded-md bg-white/15"></span>
                                <span class="rounded-md bg-white/15"></span>
                                <span class="rounded-md bg-white/15"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="px-6 pb-2 pt-5">
                    <h2 id="welcome-tour-title" class="text-xl font-bold tracking-tight">
                        Bem-vindo{{ $firstName !== '' ? ', '.$firstName : '' }}.
                    </h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                        Em dois minutos mostramos onde fica cada coisa no painel. O tour mostra só as áreas que o seu acesso libera.
                    </p>

                    <ul class="mt-4 space-y-3 text-sm">
                        <li class="flex gap-3">
                            <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-700 dark:bg-primary-900/40 dark:text-primary-200">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M4 6h16M4 12h10M4 18h7" /></svg>
                            </span>
                            <span><span class="font-semibold">O menu lateral</span> <span class="text-slate-600 dark:text-slate-300">e o que fica em cada seção: agenda, operação, secretaria.</span></span>
                        </li>
                        <li class="flex gap-3">
                            <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-700 dark:bg-primary-900/40 dark:text-primary-200">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-5.5-7-11a7 7 0 1114 0c0 5.5-7 11-7 11z" /><circle cx="12" cy="10" r="2.5" stroke-width="2" /></svg>
                            </span>
                            <span><span class="font-semibold">O contexto ativo</span> <span class="text-slate-600 dark:text-slate-300">(regional, administração e casa), que define o que você vê e grava.</span></span>
                        </li>
                        <li class="flex gap-3">
                            <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-700 dark:bg-primary-900/40 dark:text-primary-200">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M21 21l-4.3-4.3M11 18a7 7 0 100-14 7 7 0 000 14z" /></svg>
                            </span>
                            <span><span class="font-semibold">Os atalhos</span> <span class="text-slate-600 dark:text-slate-300">da busca Ctrl+K, das páginas fixadas e dos alertas.</span></span>
                        </li>
                    </ul>

                    @if ($regionalName)
                        <p class="mt-4 text-xs text-slate-500 dark:text-slate-400">Você está em <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $regionalName }}</span>.</p>
                    @endif
                    <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Para rever depois, use o botão <span class="font-semibold text-slate-700 dark:text-slate-200">Ajuda</span> no topo ou o menu da sua conta.</p>
                </div>

                <div class="flex flex-col-reverse gap-2 px-6 pb-6 pt-4 sm:flex-row sm:items-center sm:justify-end">
                    <button type="button" x-on:click="open = false; $wire.finish('skipped')"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                        Explorar sozinho
                    </button>
                    <button type="button" x-ref="start" x-on:click="open = false; $nextTick(() => window.nexusStartTour?.())"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary-600 px-5 text-sm font-semibold text-white shadow-sm shadow-primary-600/30 hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                        Começar o tour
                        <span class="text-xs font-medium text-white/75">2 min</span>
                    </button>
                </div>
            </div>
        </div>
    </template>

    <template x-if="center">
        <div class="fixed inset-0 z-[120] flex items-end justify-center sm:items-center sm:p-6" role="dialog" aria-modal="true" aria-labelledby="tutorials-title"
             x-init="$nextTick(() => $el.querySelector('[data-tutorial]')?.focus())"
             x-on:keydown.escape.window.prevent="center = false">
            <div class="absolute inset-0 bg-slate-950/65 backdrop-blur-[3px]" x-on:click="center = false"></div>

            <div class="import-modal-panel relative max-h-[100dvh] w-full overflow-y-auto overscroll-contain rounded-t-2xl bg-white text-slate-900 shadow-2xl shadow-slate-950/30 sm:max-h-[calc(100dvh-3rem)] sm:max-w-xl sm:rounded-2xl dark:bg-slate-900 dark:text-slate-100">
                <div class="flex items-start justify-between gap-4 px-6 pb-2 pt-6">
                    <div>
                        <h2 id="tutorials-title" class="text-xl font-bold tracking-tight">Tutoriais e ajuda</h2>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Reveja quando quiser. Os tutoriais usam as telas reais e não alteram nada.</p>
                    </div>
                    <button type="button" x-on:click="center = false" aria-label="Fechar tutoriais"
                        class="-mr-2 -mt-1 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 hover:text-slate-800 dark:hover:bg-slate-800 dark:hover:text-slate-100">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6L6 18" /></svg>
                    </button>
                </div>

                <ul class="space-y-2 px-4 pb-6 pt-3 sm:px-6">
                    <li>
                        <button type="button" data-tutorial x-on:click="center = false; open = true"
                            class="group flex w-full items-start gap-3 rounded-xl border border-slate-200 p-3 text-left transition hover:border-primary-300 hover:bg-primary-50/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-800 dark:hover:border-primary-700 dark:hover:bg-primary-900/20">
                            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-900/40 dark:text-primary-200">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M12 3l2.5 5.5L20 9l-4 4 1 6-5-3-5 3 1-6-4-4 5.5-.5z" /></svg>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold">Boas-vindas</span>
                                <span class="mt-0.5 block text-sm text-slate-600 dark:text-slate-300">A apresentação do primeiro acesso.</span>
                            </span>
                        </button>
                    </li>
                    @foreach ($tutorials as $tutorial)
                        <li wire:key="tutorial-{{ $tutorial['id'] }}">
                            @php($cardClass = 'group flex w-full items-start gap-3 rounded-xl border border-slate-200 p-3 text-left transition hover:border-primary-300 hover:bg-primary-50/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-800 dark:hover:border-primary-700 dark:hover:bg-primary-900/20')
                            @if ($tutorial['href'])
                                <a href="{{ $tutorial['href'] }}" wire:navigate data-tutorial x-on:click="center = false" class="{{ $cardClass }}">
                            @else
                                <button type="button" data-tutorial x-on:click="center = false; $nextTick(() => window.nexusStartTour?.(@js($tutorial['id'])))" class="{{ $cardClass }}">
                            @endif
                                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-900/40 dark:text-primary-200">
                                    @switch ($tutorial['id'])
                                        @case (\App\Support\NexusTutorials::EVENT_CREATE)
                                        @case (\App\Support\NexusTutorials::AGENDA)
                                        @case (\App\Support\NexusTutorials::EVENT_BULK_EDIT)
                                        @case (\App\Support\NexusTutorials::EVENT_BULK_DELETE)
                                        @case (\App\Support\NexusTutorials::EVENT_IMPORT)
                                        @case (\App\Support\NexusTutorials::APPROVALS)
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2" stroke-width="2" /><path stroke-width="2" stroke-linecap="round" d="M8 3v4M16 3v4M3.5 10h17M12 13v4M10 15h4" /></svg>
                                            @break
                                        @case (\App\Support\NexusTutorials::BAPTISM_LIST)
                                        @case (\App\Support\NexusTutorials::AGENDA_REPORT)
                                        @case (\App\Support\NexusTutorials::MARKINGS)
                                        @case (\App\Support\NexusTutorials::SECRETARIA_BULLETIN)
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linejoin="round" d="M7 3h8l4 4v14H7z" /><path stroke-width="2" stroke-linecap="round" d="M15 3v4h4M10 12h6M10 16h4" /></svg>
                                            @break
                                        @case (\App\Support\NexusTutorials::RESERVATIONS)
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M8 7V3M16 7V3M5 11h14M7 7h10a2 2 0 012 2v9a2 2 0 01-2 2H7a2 2 0 01-2-2V9a2 2 0 012-2z" /></svg>
                                            @break
                                        @case (\App\Support\NexusTutorials::ACCESS_REQUESTS)
                                        @case (\App\Support\NexusTutorials::USERS)
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" /></svg>
                                            @break
                                        @case (\App\Support\NexusTutorials::WHATSAPP_GROUPS)
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M21 12a8 8 0 01-11.5 7.2L4 20l1-4.2A8 8 0 1121 12z" /></svg>
                                            @break
                                        @default
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2" stroke-width="2" /><path stroke-width="2" stroke-linecap="round" d="M9 4v16M12 9h6M12 13h4" /></svg>
                                    @endswitch
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <span class="font-semibold">{{ $tutorial['title'] }}</span>
                                        <span class="text-xs font-medium tabular-nums text-slate-500 dark:text-slate-400">{{ $tutorial['duration'] }}</span>
                                        @if ($tutorial['seen'])
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">
                                                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="3" stroke-linecap="round" stroke-linejoin="round" d="M5 12l5 5L20 7" /></svg>
                                                Visto
                                            </span>
                                        @endif
                                    </span>
                                    <span class="mt-0.5 block text-sm text-slate-600 dark:text-slate-300">{{ $tutorial['description'] }}</span>
                                </span>
                            @if ($tutorial['href'])
                                </a>
                            @else
                                </button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </template>
</div>
