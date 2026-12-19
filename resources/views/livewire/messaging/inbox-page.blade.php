<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ __('Mensagens e alertas') }}</h1>
            <p class="text-sm text-slate-600 dark:text-slate-300">{{ __('Avisos, alertas e mensagens de sistema enviados para si.') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <select wire:model.live="kind" aria-label="{{ __('Tipo') }}" class="min-h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm dark:border-slate-800 dark:bg-slate-950">
                <option value="">{{ __('Todos os tipos') }}</option>
                @foreach ($kinds as $value => $meta)
                    <option value="{{ $value }}">{{ __($meta['label']) }}</option>
                @endforeach
            </select>
            <select wire:model.live="filter" aria-label="{{ __('Leitura') }}" class="min-h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm dark:border-slate-800 dark:bg-slate-950">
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
            @php
                $look = $item->message->presentation();
                $accent = [
                    'danger' => ['bar' => 'border-l-rose-500 dark:border-l-rose-500', 'dot' => 'bg-rose-500', 'text' => 'text-rose-700 dark:text-rose-300'],
                    'warning' => ['bar' => 'border-l-amber-500 dark:border-l-amber-500', 'dot' => 'bg-amber-500', 'text' => 'text-amber-800 dark:text-amber-300'],
                    'info' => ['bar' => 'border-l-sky-500 dark:border-l-sky-500', 'dot' => 'bg-sky-500', 'text' => 'text-sky-800 dark:text-sky-300'],
                    'neutral' => ['bar' => 'border-l-slate-300 dark:border-l-slate-700', 'dot' => 'bg-slate-400', 'text' => 'text-slate-600 dark:text-slate-300'],
                ][$look['tone']] ?? ['bar' => 'border-l-slate-300', 'dot' => 'bg-slate-400', 'text' => 'text-slate-600'];
            @endphp
            <article
                wire:key="inbox-{{ $item->id }}"
                data-tone="{{ $look['tone'] }}"
                class="rounded-2xl border border-l-4 p-4 {{ $accent['bar'] }} {{ $item->read_at ? 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950' : 'border-primary-200 bg-primary-50/40 dark:border-primary-900 dark:bg-primary-950/30' }}"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge :tone="$look['tone']">
                                {{ collect([__($look['kind']), $look['type'] ? __($look['type']) : null])->filter()->implode(' · ') }}
                            </x-ui.badge>
                            @if ($look['severity'])
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold {{ $accent['text'] }}">
                                    <span class="size-2 rounded-full {{ $accent['dot'] }}" aria-hidden="true"></span>
                                    {{ __('Gravidade: :level', ['level' => __($look['severity'])]) }}
                                </span>
                            @endif
                            @unless ($item->read_at)
                                <span class="text-xs font-semibold uppercase tracking-wide text-primary-700 dark:text-primary-300">{{ __('Nova') }}</span>
                            @endunless
                        </div>
                        @php $grant = $grants[$item->message->id] ?? null; @endphp
                        @if ($grant)
                            <h2 class="mt-2 text-base font-semibold text-slate-900 dark:text-slate-100">{{ $grant['title'] }}</h2>
                            <dl class="mt-2 grid gap-x-4 gap-y-1 text-sm sm:grid-cols-[auto_1fr]">
                                <dt class="text-slate-500 dark:text-slate-400">{{ __('Usuário que recebeu') }}</dt>
                                <dd class="font-medium text-slate-900 dark:text-slate-100">
                                    {{ $grant['target'] }}
                                    @if ($grant['canOpen'])
                                        · <a href="{{ route('users.edit', $grant['targetId']) }}" wire:navigate class="font-semibold text-primary-700 underline dark:text-primary-300">{{ __('Abrir usuário') }}</a>
                                    @endif
                                </dd>
                                <dt class="text-slate-500 dark:text-slate-400">{{ __('Papel atribuído') }}</dt>
                                <dd class="text-slate-800 dark:text-slate-200">{{ $grant['role'] }}</dd>
                                <dt class="text-slate-500 dark:text-slate-400">{{ __('Concedido por') }}</dt>
                                <dd class="text-slate-800 dark:text-slate-200">{{ $grant['grantedBy'] }}</dd>
                            </dl>
                        @else
                            <h2 class="mt-2 text-base font-semibold text-slate-900 dark:text-slate-100">{{ $item->message->subject }}</h2>
                            <p class="mt-1 whitespace-pre-line text-sm text-slate-700 dark:text-slate-200">{{ $item->message->body }}</p>
                        @endif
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
