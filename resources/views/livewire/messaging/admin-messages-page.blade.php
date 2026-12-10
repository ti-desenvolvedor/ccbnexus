<div class="space-y-4">
    <div>
        <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ __('Análise — mensagens e alertas') }}</h1>
        <p class="text-sm text-slate-600 dark:text-slate-300">{{ __('Visão global (todas as regionais). Apenas super-admin.') }}</p>
    </div>

    <div class="flex flex-wrap gap-2">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Pesquisar…') }}" class="min-h-11 min-w-[16rem] flex-1 rounded-xl border border-slate-200 px-3 dark:border-slate-800 dark:bg-slate-950" />
        <select wire:model.live="kind" class="min-h-11 rounded-xl border border-slate-200 px-3 dark:border-slate-800 dark:bg-slate-950">
            <option value="">{{ __('Todos os tipos') }}</option>
            <option value="message">{{ __('Mensagem') }}</option>
            <option value="notice">{{ __('Aviso') }}</option>
            <option value="alert">{{ __('Alerta') }}</option>
        </select>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-800">
        <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase dark:bg-slate-900">
                <tr>
                    <th class="px-3 py-2">{{ __('Tipo') }}</th>
                    <th class="px-3 py-2">{{ __('Assunto') }}</th>
                    <th class="px-3 py-2">{{ __('Regional') }}</th>
                    <th class="px-3 py-2">{{ __('Destinatários') }}</th>
                    <th class="px-3 py-2">{{ __('Não lidas') }}</th>
                    <th class="px-3 py-2">{{ __('E-mail falhou') }}</th>
                    <th class="px-3 py-2">{{ __('Quando') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($messages as $message)
                    <tr wire:key="adm-msg-{{ $message->id }}">
                        <td class="px-3 py-2"><x-ui.badge>{{ $message->kind }}</x-ui.badge></td>
                        <td class="px-3 py-2">
                            <div class="font-semibold text-slate-900 dark:text-slate-100">{{ $message->subject }}</div>
                            <div class="line-clamp-2 text-xs text-slate-500">{{ $message->body }}</div>
                        </td>
                        <td class="px-3 py-2">{{ $message->regional?->name ?? '—' }}</td>
                        <td class="px-3 py-2">{{ $message->recipients_count }}</td>
                        <td class="px-3 py-2">{{ $message->unread_recipients_count }}</td>
                        <td class="px-3 py-2">{{ $message->email_failed_count }}</td>
                        <td class="px-3 py-2 whitespace-nowrap">{{ $message->created_at?->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-3 py-6"><x-nexus.empty-state :title="__('Sem registos')" :description="__('Ainda não há mensagens para analisar.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $messages->links() }}</div>
</div>
