<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ __('Mensagens e alertas') }}</h1>
            <p class="text-sm text-slate-600 dark:text-slate-300">{{ __('Avisos, alertas e mensagens de sistema enviados para si.') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <select wire:model.live="filter" class="min-h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm dark:border-slate-800 dark:bg-slate-950">
                <option value="all">{{ __('Todas') }}</option>
                <option value="unread">{{ __('Não lidas (:count)', ['count' => $unreadCount]) }}</option>
            </select>
            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllRead" class="min-h-11 rounded-xl border border-slate-200 px-4 text-sm font-semibold dark:border-slate-800">
                    {{ __('Marcar todas como lidas') }}
                </button>
            @endif
        </div>
    </div>

    <div class="space-y-3">
        @forelse ($items as $item)
            <article
                wire:key="inbox-{{ $item->id }}"
                class="rounded-2xl border p-4 {{ $item->read_at ? 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950' : 'border-primary-200 bg-primary-50/40 dark:border-primary-900 dark:bg-primary-950/30' }}"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge>{{ $item->message->kind }}</x-ui.badge>
                            @unless ($item->read_at)
                                <span class="text-xs font-semibold uppercase tracking-wide text-primary-700 dark:text-primary-300">{{ __('Nova') }}</span>
                            @endunless
                        </div>
                        <h2 class="mt-2 text-base font-semibold text-slate-900 dark:text-slate-100">{{ $item->message->subject }}</h2>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700 dark:text-slate-200">{{ $item->message->body }}</p>
                        <p class="mt-2 text-xs text-slate-500">
                            {{ $item->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                            @if ($item->message->regional?->name)
                                · {{ $item->message->regional->name }}
                            @endif
                        </p>
                    </div>
                    @unless ($item->read_at)
                        <button type="button" wire:click="markRead({{ $item->id }})" class="min-h-11 shrink-0 rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white">
                            {{ __('Marcar como lida') }}
                        </button>
                    @endunless
                </div>
            </article>
        @empty
            <x-nexus.empty-state :title="__('Sem mensagens')" :description="__('Quando houver avisos ou alertas para si, aparecem aqui.')" />
        @endforelse
    </div>

    <div>{{ $items->links() }}</div>
</div>
