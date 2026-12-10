@php
    use App\Models\SystemMessage;
    use App\Services\Dashboard\OfficeOverview;
    use App\Services\Messaging\SystemMessageService;

    $user = auth()->user();
    $access = $user
        ? app(OfficeOverview::class)->accessRequestNotifications($user)
        : ['count' => 0, 'items' => []];
    $accessCount = $access['count'];
    $inboxCount = $user ? app(SystemMessageService::class)->unreadCountFor($user) : 0;
    $count = $accessCount + $inboxCount;
    $inboxItems = $user
        ? \App\Models\SystemMessageRecipient::query()
            ->with('message')
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
        : collect();
@endphp

<div
    class="relative"
    x-data="{ open:false }"
    data-notifications-menu
>
    <button
        type="button"
        class="relative inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-[rgb(var(--topbar-text)/1)] hover:bg-[rgb(var(--topbar-muted)/0.14)]"
        @click="open=!open"
        aria-label="{{ $count > 0 ? __('Notificações (:count)', ['count' => $count]) : __('Mensagens e alertas') }}"
        :aria-expanded="open"
        aria-haspopup="true"
    >
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
            <path stroke-width="2" stroke-linecap="round" d="M15 17h5l-1.4-1.4M5 7a7 7 0 0114 0v1a5 5 0 01-1 3.3V17H6v-5.7A5 5 0 015 8V7z" />
        </svg>
        @if ($count > 0)
            <span class="nexus-notify-badge" data-notifications-count>{{ $count > 99 ? '99+' : $count }}</span>
        @endif
    </button>
    <div
        x-cloak
        x-show="open"
        @click.outside="open=false"
        @keydown.escape.window="open=false"
        class="absolute right-0 z-[60] mt-2 w-80 rounded-xl border p-3 text-sm shadow-lg"
        style="border-color: rgb(var(--topbar-border) / 0.90); background-color: rgb(var(--topbar-bg) / 1); color: rgb(var(--topbar-text) / 1);"
    >
        <div class="font-semibold">{{ __('Mensagens e alertas') }}</div>

        @if ($inboxItems->isNotEmpty())
            <div class="mt-2 text-xs font-semibold uppercase tracking-wide" style="color: rgb(var(--topbar-muted) / 1);">
                {{ trans_choice(':count não lida|:count não lidas', $inboxCount, ['count' => $inboxCount]) }}
            </div>
            <ul class="mt-2 space-y-1">
                @foreach ($inboxItems as $item)
                    <li>
                        <a
                            href="{{ route('messaging.inbox') }}"
                            wire:navigate
                            class="block rounded-lg px-2 py-2 hover:bg-[rgb(var(--topbar-muted)/0.14)]"
                        >
                            <span class="block truncate font-medium">{{ $item->message?->subject }}</span>
                            <span class="block truncate text-xs" style="color: rgb(var(--topbar-muted) / 1);">
                                {{ $item->message?->kind }} · {{ $item->created_at?->diffForHumans() }}
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($accessCount > 0)
            <div class="mt-3 text-xs font-semibold uppercase tracking-wide" style="color: rgb(var(--topbar-muted) / 1);">
                {{ trans_choice(':count pedido de acesso|:count pedidos de acesso', $accessCount, ['count' => $accessCount]) }}
            </div>
            <ul class="mt-2 space-y-1">
                @foreach ($access['items'] as $item)
                    <li>
                        <a
                            href="{{ $item['href'] }}"
                            wire:navigate
                            class="block rounded-lg px-2 py-2 hover:bg-[rgb(var(--topbar-muted)/0.14)]"
                        >
                            <span class="block truncate font-medium">{{ $item['name'] }}</span>
                            <span class="block truncate text-xs" style="color: rgb(var(--topbar-muted) / 1);">
                                {{ $item['regional'] ?? __('Sem regional') }} · {{ $item['when'] }}
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($count === 0)
            <div class="mt-2" style="color: rgb(var(--topbar-muted) / 1);">{{ __('Nenhum aviso por enquanto.') }}</div>
        @endif

        <div class="mt-3 grid gap-2">
            <a
                href="{{ route('messaging.inbox') }}"
                wire:navigate
                class="flex min-h-11 items-center justify-center rounded-lg border font-semibold hover:bg-[rgb(var(--topbar-muted)/0.10)]"
                style="border-color: rgb(var(--topbar-border) / 0.90);"
            >
                {{ __('Abrir central') }}
            </a>
            @can('manage', SystemMessage::class)
                <a
                    href="{{ route('messaging.operator') }}"
                    wire:navigate
                    class="flex min-h-11 items-center justify-center rounded-lg border font-semibold hover:bg-[rgb(var(--topbar-muted)/0.10)]"
                    style="border-color: rgb(var(--topbar-border) / 0.90);"
                >
                    {{ __('Gerir mensagens') }}
                </a>
            @endcan
            @if ($accessCount > 0)
                <a
                    href="{{ route('access.requests.index') }}"
                    wire:navigate
                    class="flex min-h-11 items-center justify-center rounded-lg border font-semibold hover:bg-[rgb(var(--topbar-muted)/0.10)]"
                    style="border-color: rgb(var(--topbar-border) / 0.90);"
                >
                    {{ __('Pedidos de acesso') }}
                </a>
            @endif
        </div>
    </div>
</div>
