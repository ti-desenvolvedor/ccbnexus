<div data-tour="access-page">
@can('viewAny', \App\Models\AccessRequest::class)
    <x-nexus.screen-tour id="access-requests" class="mb-2" />
@endcan
<x-ui.card title="{{ __('Pedidos de acesso') }}">
    <div class="mb-4" data-tour="access-note">
        <label for="access-review-note" class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Justificativa (obrigatória)') }}</label>
        <textarea id="access-review-note" wire:model="review_note" rows="2" class="mt-1 w-full min-h-[44px] rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950"></textarea>
        @error('review_note') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
    </div>

    <div class="hidden overflow-x-auto md:block" data-tour="access-list">
        <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase dark:bg-slate-900">
                <tr>
                    <th class="px-3 py-2">{{ __('Solicitante') }}</th>
                    <th class="px-3 py-2">{{ __('Onde') }}</th>
                    <th class="px-3 py-2">{{ __('Departamento') }}</th>
                    <th class="px-3 py-2">{{ __('Quem autoriza') }}</th>
                    <th class="px-3 py-2">{{ __('Estado') }}</th>
                    <th class="px-3 py-2 text-right">{{ __('Ações') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($requests as $r)
                    <tr wire:key="ar-{{ $r->id }}">
                        <td class="px-3 py-2 align-top">
                            <div class="font-semibold text-slate-900 dark:text-slate-100">{{ $r->name }}</div>
                            <div class="text-slate-600 dark:text-slate-300">{{ $r->email }}</div>
                            @if ($r->phone)
                                <div class="text-xs text-slate-500">{{ $r->phone }}</div>
                            @endif
                            @if ($r->message)
                                <p class="mt-2 max-w-xs text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ \Illuminate\Support\Str::limit($r->message, 120) }}</p>
                            @endif
                        </td>
                        <td class="px-3 py-2 align-top">
                            <div>{{ $r->regional?->name ?? '—' }}</div>
                            <div class="text-xs text-slate-500">{{ $r->administration?->name ?? __('Sem administração') }}</div>
                        </td>
                        <td class="px-3 py-2 align-top">{{ $r->department_name ?: ($r->publicDepartment?->name ?? '—') }}</td>
                        <td class="px-3 py-2 align-top">{{ $r->authorizer_name ?: '—' }}</td>
                        <td class="px-3 py-2 align-top"><x-ui.badge>{{ $r->status }}</x-ui.badge></td>
                        <td class="px-3 py-2 text-right align-top space-x-2" data-tour="access-decide">
                            @if ($r->status === 'pending')
                                <button type="button" wire:click="approve({{ $r->id }})" class="min-h-[44px] text-emerald-600 hover:underline">{{ __('Aprovar') }}</button>
                                <button type="button" wire:click="reject({{ $r->id }})" class="min-h-[44px] text-rose-600 hover:underline">{{ __('Rejeitar') }}</button>
                            @elseif ($r->status === 'approved')
                                <button
                                    type="button"
                                    wire:click="resendWelcome({{ $r->id }})"
                                    wire:confirm="{{ __('Reenviar a mensagem de boas-vindas actual para :email?', ['email' => $r->email]) }}"
                                    class="min-h-[44px] text-primary-600 hover:underline"
                                >{{ __('Reenviar e-mail') }}</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" data-tour="access-empty"><x-nexus.empty-state :title="__('Sem pedidos')" :description="__('Pedidos públicos de acesso aparecem aqui.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="space-y-3 md:hidden" data-tour="access-list">
        @forelse ($requests as $r)
            <article wire:key="arm-{{ $r->id }}" class="space-y-3 rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $r->name }}</p>
                        <p class="text-sm text-slate-600 dark:text-slate-300">{{ $r->email }}</p>
                    </div>
                    <x-ui.badge>{{ $r->status }}</x-ui.badge>
                </div>
                <dl class="space-y-1 text-sm text-slate-700 dark:text-slate-200">
                    <div><dt class="inline font-semibold">{{ __('Regional:') }}</dt> <dd class="inline">{{ $r->regional?->name ?? '—' }}</dd></div>
                    <div><dt class="inline font-semibold">{{ __('Administração:') }}</dt> <dd class="inline">{{ $r->administration?->name ?? '—' }}</dd></div>
                    <div><dt class="inline font-semibold">{{ __('Departamento:') }}</dt> <dd class="inline">{{ $r->department_name ?: '—' }}</dd></div>
                    <div><dt class="inline font-semibold">{{ __('Quem autoriza:') }}</dt> <dd class="inline">{{ $r->authorizer_name ?: '—' }}</dd></div>
                </dl>
                @if ($r->message)
                    <p class="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700 dark:bg-slate-900 dark:text-slate-200">{{ $r->message }}</p>
                @endif
                @if ($r->status === 'pending')
                    <div class="flex gap-2">
                        <button type="button" wire:click="approve({{ $r->id }})" class="min-h-[44px] flex-1 rounded-xl bg-emerald-600 text-sm font-semibold text-white">{{ __('Aprovar') }}</button>
                        <button type="button" wire:click="reject({{ $r->id }})" class="min-h-[44px] flex-1 rounded-xl bg-rose-600 text-sm font-semibold text-white">{{ __('Rejeitar') }}</button>
                    </div>
                @elseif ($r->status === 'approved')
                    <button
                        type="button"
                        wire:click="resendWelcome({{ $r->id }})"
                        wire:confirm="{{ __('Reenviar a mensagem de boas-vindas actual para :email?', ['email' => $r->email]) }}"
                        class="min-h-[44px] w-full rounded-xl border border-primary-200 bg-primary-50 text-sm font-semibold text-primary-800 dark:border-primary-900 dark:bg-primary-950 dark:text-primary-100"
                    >{{ __('Reenviar e-mail') }}</button>
                @endif
            </article>
        @empty
            <div data-tour="access-empty"><x-nexus.empty-state :title="__('Sem pedidos')" :description="__('Pedidos públicos de acesso aparecem aqui.')" /></div>
        @endforelse
    </div>

    <div class="mt-4">{{ $requests->links() }}</div>
</x-ui.card>
</div>
