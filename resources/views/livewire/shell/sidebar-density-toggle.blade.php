<div class="hidden border-t px-2.5 py-2.5 lg:block" style="border-color: rgb(var(--sidebar-border) / 1);">
    <button
        type="button"
        class="sidebar-root"
        x-bind:aria-pressed="$store.nexus.sidebarDensity === 'icons'"
        x-bind:aria-label="$store.nexus.sidebarDensity === 'icons' ? @js(__('Usar menu normal')) : @js(__('Minimizar menu'))"
        x-on:click="
            const next = $store.nexus.sidebarDensity === 'icons' ? 'expanded' : 'icons';
            $store.nexus.applySidebarDensity(next);
            $wire.setDensity(next);
        "
    >
        <span class="sidebar-root-icon" aria-hidden="true">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <rect x="3" y="4" width="18" height="16" rx="2" stroke-width="2"></rect>
                <path stroke-width="2" stroke-linecap="round" d="M9 4v16"></path>
            </svg>
        </span>
        <span class="sidebar-copy min-w-0 flex-1 truncate" x-text="$store.nexus.sidebarDensity === 'icons' ? @js(__('Menu normal')) : @js(__('Minimizar menu'))"></span>
    </button>
</div>
