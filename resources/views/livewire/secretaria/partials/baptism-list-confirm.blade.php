@php
    $checkIcon = '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
    $checkIconLg = '<svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
    $smallCheck = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
    $undoIcon = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 109-9"/><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3 4v5h5"/></svg>';
    $undoIconLg = '<svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 109-9"/><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3 4v5h5"/></svg>';
    $sealIcon = '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="8" stroke-width="2"/><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.2 2.2 4.8-5"/></svg>';
    $sealIconLg = '<svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="8" stroke-width="2"/><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.2 2.2 4.8-5"/></svg>';
    $adjustIcon = '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M12 8v5"/><circle cx="12" cy="16.5" r="0.8" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="8" stroke-width="2"/></svg>';
    $adjustIconLg = '<svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M12 8v5"/><circle cx="12" cy="16.5" r="0.8" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="8" stroke-width="2"/></svg>';
    $closeIcon = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>';
@endphp

@if ($report && in_array($screen, ['listagem', 'versoes'], true))
    <section aria-labelledby="confirm-baptism-heading" data-tour="baptism-verification" class="rounded-xl border border-slate-200 bg-white px-4 py-4 dark:border-slate-800 dark:bg-slate-950">
        <div class="flex items-start gap-3">
            <span class="mt-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-100">{!! $checkIcon !!}</span>
            <div class="min-w-0">
                <h2 id="confirm-baptism-heading" class="text-base font-semibold text-slate-900 dark:text-slate-100">Verificação</h2>
                <p class="mt-1 max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-300">Marque se você conferiu esta revisão. O nome e a hora ficam na lista. A publicação só abre depois de pelo menos uma verificação.</p>
            </div>
        </div>

        @if ($confirmationBlocked && ! $checkedByMe)
            <x-nexus.alert tone="warning" class="mt-3">Publique ou oculte os itens pendentes antes de marcar verificado.</x-nexus.alert>
        @elseif ($canCheckList)
            <button
                type="button"
                x-data
                x-on:click="$dispatch('open-modal', 'baptism-check')"
                aria-pressed="{{ $checkedByMe ? 'true' : 'false' }}"
                class="mt-3 inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 {{ $checkedByMe ? 'bg-primary-600 text-white' : 'border border-slate-200 bg-white text-slate-800 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100' }}"
            >
                {!! $smallCheck !!}
                {{ $checkedByMe ? 'Verificado' : 'Marcar verificado' }}
            </button>
            @error('list_check')
                <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message>
            @enderror
            <x-modal name="baptism-check" focusable maxWidth="md">
                <div role="dialog" aria-modal="true" aria-labelledby="baptism-check-title" class="bg-white dark:bg-slate-950">
                    <header class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-4 {{ $checkedByMe ? 'bg-rose-50 dark:border-slate-800 dark:bg-rose-950/40' : 'bg-emerald-50 dark:border-slate-800 dark:bg-emerald-950/40' }}">
                        <h2 id="baptism-check-title" class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ $checkedByMe ? 'Retirar a verificação?' : 'Confirmar verificação?' }}</h2>
                        <button type="button" x-on:click="$dispatch('close')" aria-label="Fechar" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-300 dark:hover:bg-slate-900">{!! $closeIcon !!}</button>
                    </header>
                    <div class="flex flex-col items-start gap-4 px-4 py-6 sm:flex-row sm:items-center">
                        @if ($checkedByMe)
                            <span class="inline-flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-800 dark:bg-rose-950/40 dark:text-rose-200">{!! $undoIconLg !!}</span>
                        @else
                            <span class="inline-flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-100">{!! $checkIconLg !!}</span>
                        @endif
                        <p class="min-w-0 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                            {{ $checkedByMe ? 'Seu nome sai da lista de quem verificou.' : 'Seu nome e a hora ficam registrados como verificação.' }}
                        </p>
                    </div>
                    <footer class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50 px-4 py-4 sm:flex-row sm:justify-end dark:border-slate-800 dark:bg-slate-900">
                        <button type="button" x-on:click="$dispatch('close')" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100">Cancelar</button>
                        <button type="button" wire:click="toggleCheck" x-on:click="$dispatch('close')" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                            {!! $checkedByMe ? $undoIcon : $smallCheck !!}
                            {{ $checkedByMe ? 'Retirar' : 'Confirmar' }}
                        </button>
                    </footer>
                </div>
            </x-modal>
        @endif

        <h3 class="mt-5 text-sm font-semibold text-slate-900 dark:text-slate-100">Quem verificou</h3>
        @if ($checks->isEmpty())
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Nenhuma verificação ainda.</p>
        @else
            <ul class="mt-2 divide-y divide-slate-200 dark:divide-slate-800">
                @foreach ($checks as $check)
                    <li class="flex items-center justify-between gap-3 py-2 text-sm text-slate-800 dark:text-slate-100">
                        <span class="inline-flex min-w-0 items-center gap-2 font-semibold">
                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-100">{!! $smallCheck !!}</span>
                            <span class="truncate">{{ $check->user?->name ?? 'Pessoa' }}</span>
                        </span>
                        <span class="shrink-0 text-slate-600 dark:text-slate-300">{{ $check->checked_at->timezone(\App\Services\BaptismListDocumentBlocks::DISPLAY_TIMEZONE)->format('d/m/Y H:i') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="mt-5 border-t border-slate-200 pt-4 dark:border-slate-800" data-tour="baptism-approval">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-50 text-primary-700 dark:bg-slate-800 dark:text-primary-100">{!! $sealIcon !!}</span>
                <div class="min-w-0">
                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Aprovação da publicação</h3>
                    @if ($report->status === \App\Models\BaptismListReport::STATUS_READY)
                        <p class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-100">
                            Publicação aprovada
                            @if ($approverName)
                                por {{ $approverName }}
                            @endif
                            @if ($approvedAtLabel)
                                · {{ $approvedAtLabel }}
                            @endif
                            · R{{ sprintf('%02d', $report->revision) }}.
                        </p>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Gerar de novo devolve a lista a rascunho e apaga as verificações.</p>
                    @elseif ($checks->isEmpty())
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Falta pelo menos uma verificação para liberar a aprovação final.</p>
                    @elseif ($confirmationBlocked)
                        <x-nexus.alert tone="warning" class="mt-1">Publique ou oculte os itens pendentes antes de aprovar a publicação.</x-nexus.alert>
                    @elseif ($canApprovePublication)
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">A confirmação publica esta revisão.</p>
                    @else
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Há verificação. A aprovação final fica com quem escreve na secretaria.</p>
                    @endif
                </div>
            </div>

            @if ($rejectionReason !== '' && $report->status !== \App\Models\BaptismListReport::STATUS_READY)
                <p class="mt-3 flex items-start gap-2 rounded-xl bg-rose-50 px-3 py-2 text-sm text-rose-800 dark:bg-rose-950/40 dark:text-rose-200" role="status">
                    <span class="mt-0.5 shrink-0">{!! $adjustIcon !!}</span>
                    <span>
                        Reprovada
                        @if ($rejectorName)
                            por {{ $rejectorName }}
                        @endif
                        @if ($rejectedAtLabel)
                            · {{ $rejectedAtLabel }}
                        @endif
                        . Ajuste: {{ $rejectionReason }}
                    </span>
                </p>
            @endif

            @if ($canRequestApproval)
                <div class="mt-3 flex flex-col gap-3 rounded-xl border border-primary-200/70 bg-primary-50/50 px-3 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-primary-800/60 dark:bg-primary-900/20">
                    <div class="min-w-0 text-sm">
                        <p class="font-semibold text-slate-900 dark:text-slate-100">Pedir verificação e aprovação por e-mail</p>
                        @if ($lastApprovalRequest)
                            <p class="mt-0.5 text-slate-600 dark:text-slate-300">
                                Último envio{{ $lastApprovalRequest['by'] ? ' por '.$lastApprovalRequest['by'] : '' }}{{ $lastApprovalRequest['at'] ? ' · '.$lastApprovalRequest['at'] : '' }}
                                · {{ $lastApprovalRequest['sent'] }} {{ $lastApprovalRequest['sent'] === 1 ? 'pessoa' : 'pessoas' }}
                                @if ($lastApprovalRequest['failed'] > 0)
                                    <span class="font-semibold text-rose-700 dark:text-rose-300">· {{ $lastApprovalRequest['failed'] }} com falha</span>
                                @endif
                            </p>
                        @else
                            <p class="mt-0.5 text-slate-600 dark:text-slate-300">Quem tem perfil de aprovação nesta regional recebe o resumo e o link desta revisão.</p>
                        @endif
                    </div>
                    <button type="button" wire:click="openApprovalRequest" wire:loading.attr="disabled" wire:target="openApprovalRequest"
                        class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-4 text-sm font-semibold text-primary-700 shadow-sm ring-1 ring-inset ring-primary-200 hover:bg-primary-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-60 dark:bg-slate-950 dark:text-primary-200 dark:ring-primary-800 dark:hover:bg-slate-900">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" stroke-width="2" /><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3.5 6.5l8.5 6 8.5-6" /></svg>
                        {{ $lastApprovalRequest ? 'Enviar de novo' : 'Enviar para aprovação' }}
                    </button>
                </div>

                <x-modal name="baptism-request" :show="$errors->has('approvalRecipients') || $errors->has('approvalNote')" focusable maxWidth="lg">
                    <form wire:submit="sendApprovalRequest" role="dialog" aria-modal="true" aria-labelledby="baptism-request-title" class="bg-white dark:bg-slate-950" x-on:baptism-request-sent.window="$dispatch('close')">
                        <header class="flex items-center justify-between gap-3 border-b border-slate-200 bg-primary-50 px-4 py-4 dark:border-slate-800 dark:bg-primary-900/30">
                            <div class="min-w-0">
                                <h2 id="baptism-request-title" class="text-base font-semibold text-slate-900 dark:text-slate-100">Enviar para aprovação</h2>
                                <p class="text-xs text-slate-600 dark:text-slate-300">Lista de {{ $report->issue_date->format('d/m/Y') }} · R{{ sprintf('%02d', $report->revision) }}</p>
                            </div>
                            <button type="button" x-on:click="$dispatch('close')" aria-label="Fechar" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-300 dark:hover:bg-slate-900">{!! $closeIcon !!}</button>
                        </header>

                        <div class="max-h-[60vh] overflow-y-auto px-4 py-5">
                            @if ($approvalCandidates === [])
                                <div class="rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center dark:border-slate-700">
                                    <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">Ninguém com perfil de aprovação nesta regional</p>
                                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Peça a um administrador para dar o perfil da secretaria a quem aprova as listas, com e-mail no cadastro.</p>
                                </div>
                            @else
                                @foreach ([true => 'Podem aprovar', false => 'Podem verificar'] as $approves => $groupLabel)
                                    @php($group = array_values(array_filter($approvalCandidates, fn ($c) => $c['can_approve'] === (bool) $approves)))
                                    @if ($group !== [])
                                        <fieldset class="{{ $approves ? '' : 'mt-5' }}">
                                            <legend class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ $groupLabel }}</legend>
                                            <ul class="mt-2 space-y-1.5">
                                                @foreach ($group as $candidate)
                                                    <li wire:key="approval-candidate-{{ $candidate['id'] }}">
                                                        <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-3 py-2 hover:bg-slate-50 has-[:checked]:border-primary-300 has-[:checked]:bg-primary-50/60 dark:border-slate-800 dark:hover:bg-slate-900 dark:has-[:checked]:border-primary-700 dark:has-[:checked]:bg-primary-900/20">
                                                            <input type="checkbox" wire:model="approvalRecipients" value="{{ $candidate['id'] }}" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500" />
                                                            <span class="min-w-0 flex-1">
                                                                <span class="block truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $candidate['name'] }}</span>
                                                                <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $candidate['email'] }}</span>
                                                            </span>
                                                        </label>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </fieldset>
                                    @endif
                                @endforeach

                                <label for="baptism-request-note" class="mt-5 block text-xs font-semibold text-slate-700 dark:text-slate-200">Mensagem (opcional)</label>
                                <textarea id="baptism-request-note" wire:model="approvalNote" rows="3" maxlength="500" placeholder="Ex.: Incluí os batismos de domingo. Podem conferir até quinta?" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950"></textarea>
                                @error('approvalNote') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                            @endif
                            @error('approvalRecipients') <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message> @enderror
                        </div>

                        <footer class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50 px-4 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-900">
                            <p class="text-xs text-slate-500 dark:text-slate-400">A aprovação continua dentro do sistema, com login.</p>
                            <div class="flex flex-col gap-2 sm:flex-row">
                                <button type="button" x-on:click="$dispatch('close')" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100">Cancelar</button>
                                @if ($approvalCandidates !== [])
                                    <button type="submit" wire:loading.attr="disabled" wire:target="sendApprovalRequest" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-60">
                                        <span wire:loading.remove wire:target="sendApprovalRequest">Enviar para <span x-text="$wire.approvalRecipients.length"></span></span>
                                        <span wire:loading wire:target="sendApprovalRequest">Enviando…</span>
                                    </button>
                                @endif
                            </div>
                        </footer>
                    </form>
                </x-modal>
            @endif

            @if ($canApprovePublication && $report->status !== \App\Models\BaptismListReport::STATUS_READY)
                <div class="mt-3 flex flex-wrap gap-2">
                    @if ($checks->isNotEmpty() && ! $confirmationBlocked)
                        <button type="button" x-data x-on:click="$dispatch('open-modal', 'baptism-approve')" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 py-2 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                            {!! $smallCheck !!}
                            Aprovar publicação
                        </button>
                    @endif
                    <button type="button" x-data x-on:click="$dispatch('open-modal', 'baptism-reject')" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200">
                        {!! $adjustIcon !!}
                        Reprovar
                    </button>
                </div>
                @if ($checks->isNotEmpty() && ! $confirmationBlocked)
                    <x-modal name="baptism-approve" focusable maxWidth="md">
                        <div role="dialog" aria-modal="true" aria-labelledby="baptism-approve-title" class="bg-white dark:bg-slate-950">
                            <header class="flex items-center justify-between gap-3 border-b border-slate-200 bg-emerald-50 px-4 py-4 dark:border-slate-800 dark:bg-emerald-950/40">
                                <h2 id="baptism-approve-title" class="text-base font-semibold text-slate-900 dark:text-slate-100">Aprovar a publicação?</h2>
                                <button type="button" x-on:click="$dispatch('close')" aria-label="Fechar" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-300 dark:hover:bg-slate-900">{!! $closeIcon !!}</button>
                            </header>
                            <div class="flex flex-col items-start gap-4 px-4 py-6 sm:flex-row sm:items-center">
                                <span class="inline-flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-100">{!! $sealIconLg !!}</span>
                                <div class="min-w-0 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                                    <p>Esta revisão passa a versão validada.</p>
                                    @if ($openAnnotationCount > 0)
                                        <p class="mt-2 font-semibold text-rose-700 dark:text-rose-300">{{ trans_choice('{1} Ainda há 1 ajuste apontado em aberto.|[2,*] Ainda há :count ajustes apontados em aberto.', $openAnnotationCount, ['count' => $openAnnotationCount]) }}</p>
                                    @endif
                                </div>
                            </div>
                            <footer class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50 px-4 py-4 sm:flex-row sm:justify-end dark:border-slate-800 dark:bg-slate-900">
                                <button type="button" x-on:click="$dispatch('close')" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100">Cancelar</button>
                                <button type="button" wire:click="approvePublication" x-on:click="$dispatch('close')" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary-600 px-4 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                                    {!! $smallCheck !!}
                                    Aprovar publicação
                                </button>
                            </footer>
                        </div>
                    </x-modal>
                @endif
                <x-modal name="baptism-reject" :show="$errors->has('rejection_reason')" focusable maxWidth="md">
                    <form wire:submit="rejectPublication" role="dialog" aria-modal="true" aria-labelledby="baptism-reject-title" class="bg-white dark:bg-slate-950" x-on:baptism-rejected.window="$dispatch('close')">
                        <header class="flex items-center justify-between gap-3 border-b border-slate-200 bg-rose-50 px-4 py-4 dark:border-slate-800 dark:bg-rose-950/40">
                            <h2 id="baptism-reject-title" class="text-base font-semibold text-slate-900 dark:text-slate-100">Reprovar a lista</h2>
                            <button type="button" x-on:click="$dispatch('close')" aria-label="Fechar" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-300 dark:hover:bg-slate-900">{!! $closeIcon !!}</button>
                        </header>
                        <div class="px-4 py-6">
                            <div class="flex items-center gap-4">
                                <span class="inline-flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-800 dark:bg-rose-950/40 dark:text-rose-200">{!! $adjustIconLg !!}</span>
                                <p class="min-w-0 text-sm leading-relaxed text-slate-600 dark:text-slate-300">Escreva o que precisa ser ajustado. A lista continua em rascunho.</p>
                            </div>
                            <label for="baptism-rejection-reason" class="mt-4 block text-xs font-semibold text-slate-700 dark:text-slate-200">O que precisa ajustar</label>
                            <textarea id="baptism-rejection-reason" wire:model="rejection_reason" rows="3" class="mt-1 w-full min-h-11 rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950"></textarea>
                            @error('rejection_reason')
                                <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message>
                            @enderror
                        </div>
                        <footer class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50 px-4 py-4 sm:flex-row sm:justify-end dark:border-slate-800 dark:bg-slate-900">
                            <button type="button" x-on:click="$dispatch('close')" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100">Cancelar</button>
                            <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">{!! $adjustIcon !!} Reprovar</button>
                        </footer>
                    </form>
                </x-modal>
            @endif
        </div>
    </section>
@endif
