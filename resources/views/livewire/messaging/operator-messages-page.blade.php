<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ __('Gerir mensagens e alertas') }}</h1>
            <p class="text-sm text-slate-600 dark:text-slate-300">{{ __('Publique avisos e mensagens para a regional em contexto.') }}</p>
        </div>
        @if ($canAnalyze)
            <a href="{{ route('messaging.admin') }}" wire:navigate class="min-h-11 inline-flex items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold dark:border-slate-800">
                {{ __('Análise (super-admin)') }}
            </a>
        @endif
    </div>

    <x-ui.card title="{{ __('Nova publicação') }}">
        <form wire:submit="publish" class="grid gap-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="text-sm font-semibold">{{ __('Tipo') }}</label>
                    <select wire:model="kind" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-800 dark:bg-slate-950">
                        <option value="message">{{ __('Mensagem') }}</option>
                        <option value="notice">{{ __('Aviso') }}</option>
                        <option value="alert">{{ __('Alerta') }}</option>
                    </select>
                </div>
                <div>
                    <label class="text-sm font-semibold">{{ __('Destinatários') }}</label>
                    <select wire:model="audience" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-800 dark:bg-slate-950">
                        <option value="regional">{{ __('Utilizadores da regional activa') }}</option>
                        <option value="me">{{ __('Só eu (teste)') }}</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="text-sm font-semibold">{{ __('Assunto') }}</label>
                <input type="text" wire:model="subject" class="mt-1 min-h-11 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-800 dark:bg-slate-950" />
                @error('subject') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
            </div>
            <div>
                <label class="text-sm font-semibold">{{ __('Texto') }}</label>
                <textarea wire:model="body" rows="5" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 dark:border-slate-800 dark:bg-slate-950"></textarea>
                @error('body') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                @error('audience') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
            </div>
            <div>
                <x-ui.button type="submit">{{ __('Publicar na central') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <x-ui.card title="{{ __('Publicações recentes') }}">
        <div class="space-y-3">
            @forelse ($messages as $message)
                <div wire:key="op-msg-{{ $message->id }}" class="rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge>{{ $message->kind }}</x-ui.badge>
                        <span class="text-xs text-slate-500">{{ $message->created_at?->format('d/m/Y H:i') }}</span>
                        <span class="text-xs text-slate-500">{{ trans_choice(':count destinatário|:count destinatários', $message->recipients_count, ['count' => $message->recipients_count]) }}</span>
                    </div>
                    <h2 class="mt-2 font-semibold text-slate-900 dark:text-slate-100">{{ $message->subject }}</h2>
                    <p class="mt-1 line-clamp-3 text-sm text-slate-600 dark:text-slate-300">{{ $message->body }}</p>
                </div>
            @empty
                <x-nexus.empty-state :title="__('Sem publicações')" :description="__('Ainda não há mensagens neste contexto.')" />
            @endforelse
        </div>
        <div class="mt-4">{{ $messages->links() }}</div>
    </x-ui.card>
</div>
