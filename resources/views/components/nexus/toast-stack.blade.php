{{-- Toasts estilo SweetAlert2 (ícone circular + animação), sem plugin. --}}
<div
    x-data
    x-cloak
    class="pointer-events-none fixed inset-x-0 top-0 z-[110] flex flex-col items-end gap-2 p-3 sm:p-4"
    aria-live="polite"
    aria-relevant="additions"
>
    <template x-for="item in $store.nexusToast.items" :key="item.id">
        <div
            class="pointer-events-auto relative flex w-full max-w-sm items-start gap-3 overflow-hidden rounded-xl border bg-white p-3 pb-3.5 shadow-xl dark:bg-slate-900"
            :class="{
                'border-emerald-200 dark:border-emerald-800': item.tone === 'success',
                'border-amber-200 dark:border-amber-800': item.tone === 'warning',
                'border-rose-200 dark:border-rose-800': item.tone === 'danger',
                'border-slate-200 dark:border-slate-700': item.tone === 'info',
            }"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
            x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            role="status"
        >
            <span
                class="nexus-swal-icon nexus-swal-icon--toast inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                :class="{
                    'nexus-swal-icon--success text-emerald-600 dark:text-emerald-300': item.tone === 'success',
                    'nexus-swal-icon--warning text-amber-600 dark:text-amber-300': item.tone === 'warning',
                    'nexus-swal-icon--danger text-rose-600 dark:text-rose-300': item.tone === 'danger',
                    'nexus-swal-icon--info text-primary-600 dark:text-primary-300': item.tone === 'info',
                }"
            >
                <template x-if="item.tone === 'success'">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <circle class="nexus-swal-ring" cx="12" cy="12" r="9" stroke-width="2" />
                        <path class="nexus-swal-check" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.2 2.2 4.8-5" />
                    </svg>
                </template>
                <template x-if="item.tone === 'warning'">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path class="nexus-swal-ring" stroke-width="2" stroke-linejoin="round" d="M12 3.5 20.5 18.5h-17z" />
                        <path stroke-width="2" stroke-linecap="round" d="M12 9v4" />
                        <circle cx="12" cy="16.2" r="0.8" fill="currentColor" stroke="none" />
                    </svg>
                </template>
                <template x-if="item.tone === 'danger'">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <circle class="nexus-swal-ring" cx="12" cy="12" r="9" stroke-width="2" />
                        <path class="nexus-swal-x" stroke-width="2.5" stroke-linecap="round" d="M9 9l6 6M15 9l-6 6" />
                    </svg>
                </template>
                <template x-if="item.tone === 'info'">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <circle class="nexus-swal-ring" cx="12" cy="12" r="9" stroke-width="2" />
                        <path stroke-width="2" stroke-linecap="round" d="M12 11v5" />
                        <circle cx="12" cy="8" r="0.8" fill="currentColor" stroke="none" />
                    </svg>
                </template>
            </span>
            <div class="min-w-0 flex-1 pt-0.5">
                <p class="text-sm font-semibold text-slate-900 dark:text-slate-50" x-show="item.title" x-text="item.title"></p>
                <p class="text-sm leading-snug text-slate-700 dark:text-slate-200" x-text="item.message"></p>
            </div>
            <button
                type="button"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:bg-slate-800"
                x-on:click="$store.nexusToast.dismiss(item.id)"
                aria-label="{{ __('Fechar') }}"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                </svg>
            </button>
            <span
                class="nexus-toast-timer absolute bottom-0 left-3 right-3 h-0.5 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700"
                x-show="item.timeout > 0"
            >
                <span
                    class="nexus-toast-timer-bar block h-full origin-left bg-current"
                    :class="{
                        'text-emerald-500': item.tone === 'success',
                        'text-amber-500': item.tone === 'warning',
                        'text-rose-500': item.tone === 'danger',
                        'text-primary-500': item.tone === 'info',
                    }"
                    :style="`animation-duration: ${item.timeout}ms`"
                ></span>
            </span>
        </div>
    </template>
</div>
