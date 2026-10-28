@props([
    'title' => null,
])

@php
    $currentRoute = request()->route()?->getName() ?? '';
    $currentLabel = trim((string) ($title ?: '')) ?: __('Página');
    $currentUrl = \App\Support\InternalUrl::fromRequest();
    $pinnedPages = auth()->user()?->pinnedPages() ?? [];
    $isPinned = collect($pinnedPages)->contains(fn ($p) => ($p['route'] ?? '') === $currentRoute);
@endphp

@if ($currentRoute !== '')
    <div
        class="relative"
        x-data="{
            pinned: @js($isPinned),
            route: @js($currentRoute),
            label: @js($currentLabel),
            url: @js($currentUrl),
            saving: false,
            _saveTimer: null,
            toInternalPath(raw) {
                try {
                    if (typeof raw !== 'string' || !raw.trim()) return '';
                    const value = raw.trim();
                    if (value.startsWith('/') && !value.startsWith('//')) return value;
                    const parsed = new URL(value, window.location.origin);
                    if (parsed.origin !== window.location.origin) return '';
                    return parsed.pathname + parsed.search;
                } catch {
                    return '';
                }
            },
            syncFromScreen() {
                const el = document.getElementById('nexusCurrentScreen');
                const route = (el?.dataset?.route || this.route || '').trim();
                const label = (el?.dataset?.title || this.label || @js(__('Página'))).trim() || @js(__('Página'));
                const url = this.toInternalPath(el?.dataset?.url || this.url);
                if (route) this.route = route;
                if (label) this.label = label;
                if (url) this.url = url;
                const pages = Alpine.store('nexus')?.pinnedPages;
                if (Array.isArray(pages) && this.route) {
                    this.pinned = pages.some((p) => p && p.route === this.route);
                }
            },
            finish() {
                if (this._saveTimer) {
                    clearTimeout(this._saveTimer);
                    this._saveTimer = null;
                }
                this.saving = false;
            },
            dispatchToggle(payload, triesLeft = 6) {
                try {
                    if (window.Livewire?.dispatch) {
                        window.Livewire.dispatch('nexus-toggle-pinned-page', payload);
                        return;
                    }
                } catch {
                    /* ignore */
                }
                if (triesLeft <= 0) {
                    this.finish();
                    return;
                }
                window.setTimeout(() => this.dispatchToggle(payload, triesLeft - 1), 250);
            },
            toggle() {
                if (this.saving) return;
                this.syncFromScreen();
                const url = this.toInternalPath(this.url);
                if (!this.route || !url) {
                    return;
                }
                this.saving = true;
                this._saveTimer = setTimeout(() => {
                    this.saving = false;
                    this._saveTimer = null;
                }, 8000);
                this.dispatchToggle({ route: this.route, label: this.label, url });
            },
            init() {
                window.addEventListener('nexus-pinned-updated', (e) => {
                    const pages = e?.detail?.pages;
                    if (Array.isArray(pages)) {
                        this.pinned = pages.some((p) => p && p.route === this.route);
                    } else if (typeof e?.detail?.pinned === 'boolean') {
                        this.pinned = !!e.detail.pinned;
                    }
                    this.finish();
                });
                document.addEventListener('livewire:navigated', () => this.syncFromScreen());
            },
        }"
    >
        <button
            type="button"
            class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-[rgb(var(--topbar-text)/1)] hover:bg-[rgb(var(--topbar-muted)/0.14)] disabled:opacity-60"
            x-bind:title="pinned ? @js(__('Remover dos favoritos')) : @js(__('Adicionar aos favoritos'))"
            x-bind:aria-label="pinned ? @js(__('Remover dos favoritos')) : @js(__('Adicionar aos favoritos'))"
            x-bind:aria-pressed="pinned"
            x-bind:disabled="saving"
            @click="toggle()"
        >
            <svg x-show="!pinned" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
            </svg>
            <svg x-show="pinned" x-cloak class="h-5 w-5 text-amber-500" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.006 5.404.434c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.434 2.082-5.005Z" clip-rule="evenodd" />
            </svg>
        </button>
    </div>
@endif
