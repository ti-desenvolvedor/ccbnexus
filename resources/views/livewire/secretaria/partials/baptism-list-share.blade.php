@php
    $tz = \App\Services\BaptismListDocumentBlocks::DISPLAY_TIMEZONE;
    $kinds = [
        \App\Models\BaptismListShareLink::KIND_PREVIEW => [
            'title' => __('Prévia para revisão'),
            'icon' => 'eye',
            'tile' => 'bg-primary-50 text-primary-700 ring-primary-100 dark:bg-primary-900/30 dark:text-primary-200 dark:ring-primary-800/60',
            'hint' => __('Sempre a revisão mais recente desta data.'),
            'available' => true,
            'days' => [\App\Services\BaptismListShareLinks::VALID_DAYS],
        ],
        \App\Models\BaptismListShareLink::KIND_APPROVED => [
            'title' => __('Versão aprovada'),
            'icon' => 'seal',
            'tile' => 'bg-emerald-50 text-emerald-700 ring-emerald-100 dark:bg-emerald-950/50 dark:text-emerald-200 dark:ring-emerald-900/60',
            'hint' => $approvedRevision
                ? __('Última revisão aprovada (R:rev).', ['rev' => sprintf('%02d', $approvedRevision->revision)])
                : __('Disponível quando uma revisão desta data for aprovada.'),
            'available' => (bool) $approvedRevision,
            'days' => \App\Services\BaptismListShareLinks::APPROVED_DAYS,
        ],
    ];
    $activeCount = $shareLinks->count();
    $subtleButton = 'inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-slate-700 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-50 dark:text-slate-200 dark:hover:bg-slate-800';
@endphp

<div class="relative" x-data="{ shareOpen: false }" @keydown.escape.window="shareOpen = false" data-tour="baptism-share">
    <button
        type="button"
        x-on:click="shareOpen = !shareOpen"
        :aria-expanded="shareOpen"
        aria-haspopup="dialog"
        aria-controls="baptism-share-panel"
        class="{{ $actionButton }} w-full lg:w-auto"
    >
        <x-nexus.glyph name="share" class="h-4 w-4 text-primary-600 dark:text-primary-400" />
        {{ __('Compartilhar') }}
        @if ($activeCount > 0)
            <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-emerald-100 px-1.5 text-xs font-semibold tabular-nums text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200" title="{{ trans_choice('{1} 1 link ativo|[2,*] :count links ativos', $activeCount, ['count' => $activeCount]) }}">{{ $activeCount }}</span>
        @endif
        <x-nexus.glyph name="chevron-down" class="h-4 w-4 text-slate-400 transition-transform duration-200" ::class="shareOpen && 'rotate-180'" />
    </button>

    <div
        id="baptism-share-panel"
        x-cloak
        x-show="shareOpen"
        x-on:click.outside="shareOpen = false"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-1 scale-[0.98]"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        role="dialog"
        aria-labelledby="share-baptism-heading"
        class="fixed inset-x-3 top-20 z-[60] origin-top-right overflow-hidden rounded-2xl border border-slate-200 bg-white text-left shadow-[0_12px_32px_-8px_rgba(15,23,42,0.22),0_2px_6px_rgba(15,23,42,0.06)] sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-2 sm:w-[27rem] dark:border-slate-700 dark:bg-slate-950"
    >
        <header class="flex items-start justify-between gap-3 px-5 pb-3 pt-4">
            <div class="min-w-0">
                <h2 id="share-baptism-heading" class="text-base font-semibold text-slate-900 dark:text-slate-50">{{ __('Compartilhar para revisão') }}</h2>
                <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">
                    {{ __('Lista de :date · link público, sem login. Prévia vale 7 dias; versão aprovada, 15 ou 30 dias.', ['date' => $report->issue_date->format('d/m/Y')]) }}
                </p>
            </div>
            <button type="button" x-on:click="shareOpen = false" aria-label="{{ __('Fechar') }}" class="-mr-2 -mt-1 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-400 dark:hover:bg-slate-900">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </header>

        @error('shareLink')
            <div class="px-5"><x-nexus.inline-message>{{ $message }}</x-nexus.inline-message></div>
        @enderror

        <ul class="divide-y divide-slate-100 border-t border-slate-100 dark:divide-slate-800 dark:border-slate-800">
            @foreach ($kinds as $kind => $info)
                @php($link = $shareLinks->get($kind))
                <li wire:key="share-link-{{ $kind }}" class="px-5 py-4">
                    <div class="flex items-start gap-3">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset {{ $info['tile'] }}">
                            <x-nexus.glyph :name="$info['icon']" class="h-5 w-5" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $info['title'] }}</p>
                                @if ($link)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-200 dark:ring-emerald-900">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                        {{ __('Ativo') }}
                                    </span>
                                @elseif (! $info['available'])
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ __('Aguarda aprovação') }}</span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">{{ $info['hint'] }}</p>
                            @if ($link)
                                <p class="mt-0.5 text-xs tabular-nums text-slate-500 dark:text-slate-400">
                                    {{ __('Até :at', ['at' => $link->expires_at->timezone($tz)->format('d/m H:i')]) }}
                                    · {{ trans_choice('{0} ainda não aberto|{1} aberto 1 vez|[2,*] aberto :count vezes', $link->views_count, ['count' => $link->views_count]) }}
                                    @if ($link->last_viewed_at)
                                        · {{ __('último :at', ['at' => $link->last_viewed_at->timezone($tz)->format('d/m H:i')]) }}
                                    @endif
                                </p>
                            @endif
                        </div>
                    </div>

                    @if ($link)
                        <div
                            class="mt-3"
                            x-data="{
                                copied: false,
                                async copy() {
                                    try {
                                        await navigator.clipboard.writeText(this.$refs.url.value);
                                    } catch (e) {
                                        this.$refs.url.select();
                                        document.execCommand('copy');
                                    }
                                    this.copied = true;
                                    setTimeout(() => this.copied = false, 2000);
                                },
                            }"
                        >
                            <label for="share-url-{{ $kind }}" class="sr-only">{{ __('Endereço do link') }}</label>
                            <div class="flex items-stretch overflow-hidden rounded-xl border border-slate-200 bg-slate-50 focus-within:ring-2 focus-within:ring-primary-500 dark:border-slate-700 dark:bg-slate-900">
                                <input
                                    id="share-url-{{ $kind }}"
                                    x-ref="url"
                                    type="text"
                                    readonly
                                    value="{{ $link->url() }}"
                                    x-on:focus="$el.select()"
                                    class="min-h-11 w-full min-w-0 flex-1 border-0 bg-transparent px-3 text-sm text-slate-700 focus:outline-none focus:ring-0 dark:text-slate-200"
                                />
                                <button
                                    type="button"
                                    x-on:click="copy()"
                                    class="inline-flex min-h-11 shrink-0 items-center gap-1.5 bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700 focus:outline-none focus-visible:bg-primary-700"
                                >
                                    <x-nexus.glyph name="check" class="h-4 w-4" x-show="copied" x-cloak />
                                    <x-nexus.glyph name="copy" class="h-4 w-4" x-show="!copied" />
                                    <span x-text="copied ? @js(__('Copiado')) : @js(__('Copiar'))">{{ __('Copiar') }}</span>
                                </button>
                            </div>
                            <div class="mt-2 flex flex-wrap items-center gap-1">
                                <a href="{{ $link->url() }}" target="_blank" rel="noopener noreferrer" class="{{ $subtleButton }}">
                                    <x-nexus.glyph name="external" class="h-4 w-4 text-slate-500 dark:text-slate-400" />
                                    {{ __('Abrir') }}
                                </a>
                                @foreach ($info['days'] as $days)
                                    <button type="button" wire:click="renewShareLink({{ $link->id }}, {{ $days }})" wire:loading.attr="disabled" wire:target="renewShareLink" class="{{ $subtleButton }}">
                                        <x-nexus.glyph name="refresh" class="h-4 w-4 text-slate-500 dark:text-slate-400" />
                                        {{ __('Renovar :days dias', ['days' => $days]) }}
                                    </button>
                                @endforeach
                                <button
                                    type="button"
                                    wire:click="revokeShareLink({{ $link->id }})"
                                    wire:confirm="{{ __('Revogar este link? Quem já recebeu o endereço deixa de conseguir abrir.') }}"
                                    class="ml-auto inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-rose-700 hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-rose-300 dark:hover:bg-rose-950/40"
                                >
                                    <x-nexus.glyph name="ban" class="h-4 w-4" />
                                    {{ __('Revogar') }}
                                </button>
                            </div>
                        </div>
                    @elseif ($info['available'])
                        <div class="mt-3 flex gap-2">
                            @foreach ($info['days'] as $days)
                                @php($call = count($info['days']) > 1 ? "createShareLink('{$kind}', {$days})" : "createShareLink('{$kind}')")
                                <button
                                    type="button"
                                    wire:click="{{ $call }}"
                                    wire:loading.attr="disabled"
                                    wire:target="{{ $call }}"
                                    class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 text-sm font-semibold text-slate-800 hover:border-primary-300 hover:bg-primary-50/60 hover:text-primary-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-60 dark:border-slate-700 dark:text-slate-100 dark:hover:border-primary-700 dark:hover:bg-primary-900/20"
                                >
                                    <span wire:loading.remove wire:target="{{ $call }}" class="inline-flex items-center gap-2">
                                        <x-nexus.glyph name="plus" class="h-4 w-4" />
                                        {{ count($info['days']) > 1 ? __('Gerar link por :days dias', ['days' => $days]) : __('Gerar link') }}
                                    </span>
                                    <span wire:loading.flex wire:target="{{ $call }}" class="items-center gap-2">
                                        <x-nexus.glyph name="spinner" class="h-4 w-4 animate-spin" />
                                        {{ __('Gerando…') }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>

        <footer class="flex items-start gap-2.5 border-t border-slate-100 bg-slate-50 px-5 py-3 text-xs leading-relaxed text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
            <x-nexus.glyph name="lock" class="mt-px h-4 w-4 text-slate-400 dark:text-slate-500" />
            <p>{{ __('Só ver e imprimir: sem download e sem copiar texto. Cada folha leva marca d’água com a data do acesso. Print de tela continua possível.') }}</p>
        </footer>
    </div>
</div>
