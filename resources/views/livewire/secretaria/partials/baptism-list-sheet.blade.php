{{-- Folhas A4 do PDF/Word. sandbox sem scripts: só a página pai mexe no zoom e na rolagem. --}}
<div
    x-data="{
        expanded: false,
        scroll: 0,
        seenTick: null,
        pages: 0,
        doc() { return this.$refs.frame?.contentDocument },
        fit() {
            const frame = this.$refs.frame;
            const doc = this.doc();
            if (! frame || ! doc || ! doc.documentElement) return;
            const pageWidth = (210 * 96 / 25.4) + 24;
            doc.documentElement.style.zoom = Math.min(1.4, frame.clientWidth / pageWidth);
        },
        loaded() {
            const frame = this.$refs.frame;
            const doc = this.doc();
            if (! doc || ! doc.body) return;
            this.fit();
            this.pages = doc.querySelectorAll('.sheet-page').length;
            const win = frame.contentWindow;
            const focus = frame.dataset.focus;
            const tick = frame.dataset.tick;
            const target = focus ? doc.querySelector('[data-preview-section=' + CSS.escape(focus) + ']') : null;
            if (target && tick !== this.seenTick) {
                this.seenTick = tick;
                target.scrollIntoView({ block: 'start' });
                target.classList.add('preview-focus');
                setTimeout(() => target.classList.remove('preview-focus'), 1800);
            } else {
                win.scrollTo(0, this.scroll);
            }
            win.addEventListener('scroll', () => { this.scroll = win.scrollY }, { passive: true });
            this.drawPins();
        },
        {{-- Ajustes apontados no link de revisão: número no ponto marcado; texto no title (sem script no iframe). --}}
        drawPins() {
            const doc = this.doc();
            let notes = [];
            try { notes = JSON.parse(this.$refs.frame.dataset.notes || '[]'); } catch (e) { notes = []; }
            if (! doc || ! notes.length || doc.getElementById('nexus-pin-style')) return;
            const style = doc.createElement('style');
            style.id = 'nexus-pin-style';
            style.textContent = '.sheet-page{position:relative}'
                + '.nexus-pin{position:absolute;z-index:6;display:flex;align-items:center;justify-content:center;width:24px;height:24px;transform:translate(-50%,-50%);border:2px solid #fff;border-radius:999px;background:#e11d48;color:#fff;font:700 11px/1 Arial,sans-serif;box-shadow:0 2px 6px rgba(11,18,32,.35);cursor:help}'
                + '.nexus-pin--ok{background:#059669;opacity:.75}';
            doc.head.appendChild(style);
            const pages = doc.querySelectorAll('.sheet-page');
            notes.forEach((note) => {
                const page = pages[note.page];
                if (! page) return;
                const pin = doc.createElement('span');
                pin.className = 'nexus-pin' + (note.resolved ? ' nexus-pin--ok' : '');
                pin.style.left = note.x + '%';
                pin.style.top = note.y + '%';
                pin.textContent = note.number;
                pin.title = note.number + '. ' + note.body + ' — ' + note.author + (note.resolved ? ' (resolvido)' : '');
                page.appendChild(pin);
            });
        },
    }"
    x-init="$nextTick(() => { if (doc()?.readyState === 'complete' && doc().querySelector('.sheet-page')) loaded() })"
    x-on:resize.window.debounce.150ms="fit()"
    x-on:keydown.escape.window="expanded = false"
    x-effect="expanded; $nextTick(() => fit())"
    {{-- sticky cria camada própria: ao ampliar ela precisa subir acima da barra do topo (z-30) e do menu (z-50). --}}
    :class="expanded && 'z-[70]'"
    data-tour="baptism-sheet"
    class="{{ $sheetWrapper ?? 'relative' }} {{ $sheetHeight ?? 'h-[calc(100vh-6rem)]' }}"
>
    <div x-cloak x-show="expanded" x-transition.opacity x-on:click="expanded = false" class="fixed inset-0 z-[65] bg-slate-950/60" aria-hidden="true"></div>
    <div
        :class="expanded ? 'fixed inset-3 z-[70] sm:inset-6' : 'relative h-full'"
        class="flex min-h-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900"
        :role="expanded ? 'dialog' : null"
        :aria-modal="expanded ? 'true' : null"
        aria-label="{{ __('Pré-visualização do PDF / Word') }}"
    >
        <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-3 py-2 dark:border-slate-700">
            <div class="min-w-0">
                <p class="flex items-center gap-1.5 text-sm font-semibold text-slate-900 dark:text-slate-100">
                    <x-nexus.glyph name="eye" class="h-4 w-4 text-primary-600" />
                    {{ __('Pré-visualização do PDF / Word') }}
                </p>
                <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Mesmas fontes, colunas e quebras da exportação') }}<span x-show="pages > 0" x-cloak> · <span x-text="pages"></span> {{ __('pág.') }}</span>
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-1">
                <span wire:loading.flex class="hidden items-center gap-1 text-xs font-medium text-slate-500 dark:text-slate-400" role="status">
                    <x-nexus.glyph name="spinner" class="h-3.5 w-3.5 animate-spin" />
                    {{ __('Atualizando…') }}
                </span>
                <button
                    type="button"
                    data-tour="baptism-sheet-expand"
                    x-on:click="expanded = ! expanded"
                    class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-200 dark:hover:bg-slate-800"
                    :aria-pressed="expanded"
                >
                    <x-nexus.glyph name="layout" class="h-4 w-4" />
                    <span x-text="expanded ? @js(__('Reduzir')) : @js(__('Ampliar'))">{{ __('Ampliar') }}</span>
                </button>
                @if ($closable ?? false)
                    <button
                        type="button"
                        wire:click="toggleSheetPreview"
                        class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-200 dark:hover:bg-slate-800"
                        title="{{ __('Ocultar pré-visualização') }}"
                    >
                        <x-nexus.glyph name="eye-off" class="h-4 w-4" />
                        <span class="sr-only">{{ __('Ocultar pré-visualização') }}</span>
                    </button>
                @endif
            </div>
        </div>
        <iframe
            x-ref="frame"
            x-on:load="loaded()"
            title="{{ __('Pré-visualização da lista em folhas A4') }}"
            sandbox="allow-same-origin"
            data-focus="{{ $previewFocus }}"
            data-tick="{{ $previewTick }}"
            data-notes="{{ json_encode($annotationPins ?? []) }}"
            srcdoc="{{ $sheetHtml }}"
            class="min-h-0 w-full flex-1 bg-slate-200 dark:bg-slate-800"
        ></iframe>
    </div>
</div>
