@php
    $tz = config('app.timezone');
    $noticeLocked = $activeNotice?->isSentManual() ?? false;
    $canGenerate = $selectedEvent && auth()->user()?->can('update', $selectedEvent);
    $canSave = $activeNotice?->isDraft() && auth()->user()?->can('update', $activeNotice);
    $canMark = $activeNotice?->isDraft() && auth()->user()?->can('markSent', $activeNotice);
@endphp

<div class="space-y-4">
    @if (! $activeRegionalId)
        <x-nexus.alert tone="warning">
            Esta tela mostra as regionais a que tem acesso. Selecione uma regional no topo antes de gerar, guardar ou marcar um aviso.
        </x-nexus.alert>
    @endif

    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-white p-3 shadow-sm sm:p-4 lg:flex-row lg:flex-wrap lg:items-end dark:border-slate-800/80 dark:bg-slate-950">
        <div class="w-full lg:max-w-sm lg:flex-1">
            <label for="wa-search" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Buscar eventos</label>
            <div class="relative mt-1">
                <x-nexus.glyph name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 dark:text-slate-500" />
                <input id="wa-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Pelo título do evento" class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-white py-2 pl-10 pr-3 text-base placeholder:text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:placeholder:text-slate-400" />
            </div>
        </div>
        <div class="w-full sm:w-56">
            <label for="wa-send-filter" class="text-xs font-semibold text-slate-700 dark:text-slate-200">Envio</label>
            <x-nexus.searchable-select
                id="wa-send-filter"
                wire:model.live="sendFilter"
                class="mt-1"
                placeholder="Todos"
                search-placeholder="Buscar situação..."
                :options="[
                    ['value' => 'all', 'label' => 'Todos'],
                    ['value' => 'pending', 'label' => 'Pendentes'],
                    ['value' => 'sent', 'label' => 'Já enviados'],
                ]"
            />
        </div>
        <label for="wa-hide-past" class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100 dark:hover:bg-slate-900">
            <input id="wa-hide-past" type="checkbox" wire:model.live="hidePast" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500 dark:border-slate-700" />
            <x-nexus.glyph name="eye-off" class="h-4 w-4 text-slate-500 dark:text-slate-400" />
            Ocultar o que já passou
        </label>
        <a href="{{ route('agenda.events.index') }}" wire:navigate class="inline-flex min-h-11 items-center text-sm font-semibold text-primary-600 hover:underline">{{ __('Voltar') }}</a>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <x-ui.card>
            @if ($events->isEmpty())
                <x-nexus.empty-state
                    title="Nenhum aviso nesta fila"
                    description="Ajuste a busca, mostre o que já passou ou confira se o evento tem WhatsApp ativo."
                    :href="route('agenda.events.index')"
                    action-label="Abrir agenda"
                />
            @else
                <div class="space-y-3 md:hidden">
                    @foreach ($events as $e)
                        @php
                            $past = $noticeService->queueHasPassed($e);
                            $startsAt = $noticeService->queueStartsAt($e)?->timezone($tz);
                            $latest = $e->latestWhatsAppNotice;
                        @endphp
                        <article wire:key="wa-card-{{ $e->id }}" @class([
                            'rounded-xl border p-3 text-sm shadow-sm',
                            'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950' => ! $past,
                            'border-slate-100 bg-slate-50 text-slate-500 shadow-none dark:border-slate-900 dark:bg-slate-900/40 dark:text-slate-400' => $past,
                        ])>
                            <div class="flex items-start justify-between gap-3">
                                <div @class(['min-w-0 text-base', 'font-semibold text-slate-900 dark:text-slate-100' => ! $past])>{{ $e->displayTitle() }}</div>
                                @if ($past)
                                    <x-ui.badge tone="neutral" class="shrink-0">Já passou</x-ui.badge>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-slate-500">{{ $e->eventType?->name }}@if($e->regional) · {{ $e->regional->name }}@endif</p>
                            <p class="mt-2 inline-flex items-center gap-2 tabular-nums">
                                <x-nexus.glyph name="clock" class="h-4 w-4 text-slate-400 dark:text-slate-500" />
                                {{ $startsAt?->format('d/m/Y H:i') ?? 'Data não informada' }}
                            </p>
                            <div class="mt-2">
                                @if (! $latest)
                                    <x-ui.badge tone="neutral">Sem aviso</x-ui.badge>
                                @elseif ($latest->isSentManual())
                                    <x-ui.badge tone="success">Enviado em {{ $latest->sent_at?->timezone($tz)->format('d/m/Y H:i') }}@if($latest->sender) por {{ $latest->sender->name }}@endif</x-ui.badge>
                                @else
                                    <x-ui.badge tone="warning">Rascunho</x-ui.badge>
                                @endif
                            </div>
                            @can('update', $e)
                                <div class="mt-3">
                                    <x-ui.button size="sm" type="button" class="min-h-11" wire:click="openEditor({{ $e->id }})">Gerar / editar</x-ui.button>
                                </div>
                            @endcan
                        </article>
                    @endforeach
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                        <caption class="sr-only">Fila de avisos WhatsApp</caption>
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-600 dark:bg-slate-900 dark:text-slate-300">
                            <tr>
                                <th class="px-4 py-3">Evento</th>
                                <th class="px-4 py-3">Próxima data</th>
                                <th class="px-4 py-3">Aviso</th>
                                <th class="px-4 py-3 text-right">{{ __('Ações') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($events as $e)
                                @php
                                    $past = $noticeService->queueHasPassed($e);
                                    $startsAt = $noticeService->queueStartsAt($e)?->timezone($tz);
                                    $latest = $e->latestWhatsAppNotice;
                                @endphp
                                <tr wire:key="wa-ev-{{ $e->id }}" @class(['transition hover:bg-slate-50/70 dark:hover:bg-slate-900/40', 'bg-slate-50 text-slate-500 dark:bg-slate-900/40 dark:text-slate-400' => $past])>
                                    <td class="px-4 py-3">
                                        <div @class(['font-medium', 'text-slate-900 dark:text-slate-100' => ! $past])>{{ $e->displayTitle() }}@if ($past) <x-ui.badge tone="neutral" class="ml-2">Já passou</x-ui.badge>@endif</div>
                                        <div class="text-xs text-slate-500">{{ $e->eventType?->name }} @if($e->regional) · {{ $e->regional->name }} @endif</div>
                                    </td>
                                    <td class="px-4 py-3 tabular-nums text-slate-600 dark:text-slate-300">{{ $startsAt?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="px-4 py-3">
                                        @if (! $latest)
                                            <x-ui.badge tone="neutral">Sem aviso</x-ui.badge>
                                        @elseif ($latest->isSentManual())
                                            <x-ui.badge tone="success">Enviado em {{ $latest->sent_at?->timezone($tz)->format('d/m/Y H:i') }}@if($latest->sender) por {{ $latest->sender->name }}@endif</x-ui.badge>
                                        @else
                                            <x-ui.badge tone="warning">Rascunho</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @can('update', $e)
                                            <x-ui.button size="sm" type="button" class="min-h-11" wire:click="openEditor({{ $e->id }})">Gerar / editar</x-ui.button>
                                        @else
                                            <span class="text-xs text-slate-500">Só leitura</span>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <div class="mt-4">{{ $events->links() }}</div>
        </x-ui.card>

        <x-ui.card>
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <div class="text-sm font-semibold text-slate-800 dark:text-slate-100">Editor</div>
                    @if ($selectedEvent)
                        <div class="text-xs text-slate-500">{{ $selectedEvent->displayTitle() }}</div>
                    @endif
                </div>

                @if (! $show_editor)
                    <p class="text-sm text-slate-600 dark:text-slate-300">Selecione um evento para gerar o aviso.</p>
                @endif

                @if ($show_editor)
                    <div>
                        <label class="text-xs font-semibold text-slate-500">Template</label>
                        <x-nexus.searchable-select wire:model="selected_template_id" class="mt-1" empty-label="—" search-placeholder="Buscar modelo..." :options="$templates" />
                        @error('selected_template_id')
                            <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message>
                        @enderror
                        <div class="mt-2 flex flex-wrap gap-2">
                            @if ($canGenerate)
                                @if ($active_notice_id)
                                    <x-ui.button size="sm" type="button" class="min-h-11" x-data x-on:click="$dispatch('open-modal', 'wa-regenerate-draft')">Gerar rascunho</x-ui.button>
                                @else
                                    <x-ui.button size="sm" type="button" class="min-h-11" wire:click="generate">Gerar rascunho</x-ui.button>
                                @endif
                            @endif
                            @if ($canSave)
                                <x-ui.button size="sm" type="button" class="min-h-11" variant="secondary" wire:click="saveDraft">Guardar rascunho</x-ui.button>
                            @else
                                <x-ui.button size="sm" type="button" class="min-h-11" variant="secondary" disabled>Guardar rascunho</x-ui.button>
                            @endif
                            @if ($canMark)
                                <x-ui.button
                                    size="sm"
                                    type="button"
                                    class="min-h-11"
                                    variant="secondary"
                                    wire:click="markSent"
                                    wire:confirm="Marcar este aviso como enviado? O texto e quem enviou ficam no histórico."
                                >Marcar enviado</x-ui.button>
                            @else
                                <x-ui.button size="sm" type="button" class="min-h-11" variant="secondary" disabled>Marcar enviado</x-ui.button>
                            @endif
                        </div>
                        @error('active_notice_id')
                            <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message>
                        @enderror
                        @error('body_final')
                            <x-nexus.inline-message>{{ $message }}</x-nexus.inline-message>
                        @enderror
                    </div>

                    @if ($active_notice_id)
                        <x-modal name="wa-regenerate-draft" focusable maxWidth="md">
                            <div role="dialog" aria-modal="true" aria-labelledby="wa-regenerate-draft-title" class="bg-white dark:bg-slate-950">
                                <header class="flex items-center justify-between gap-3 border-b border-slate-200 bg-rose-50 px-4 py-4 dark:border-slate-800 dark:bg-rose-950/40">
                                    <h2 id="wa-regenerate-draft-title" class="text-base font-semibold text-slate-900 dark:text-slate-100">Gerar um rascunho novo?</h2>
                                    <button type="button" x-on:click="$dispatch('close')" aria-label="Fechar" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-slate-300 dark:hover:bg-slate-900">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                                    </button>
                                </header>
                                <p class="px-4 py-6 text-sm leading-relaxed text-slate-600 dark:text-slate-300">O texto do editor é trocado pelo modelo escolhido. O que foi editado e não guardado se perde; o rascunho anterior continua no histórico.</p>
                                <footer class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50 px-4 py-4 sm:flex-row sm:justify-end dark:border-slate-800 dark:bg-slate-900">
                                    <button type="button" x-on:click="$dispatch('close')" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100">Cancelar</button>
                                    <button type="button" wire:click="generate" x-on:click="$dispatch('close')" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-rose-600 px-4 text-sm font-semibold text-white focus-visible:ring-2 focus-visible:ring-primary-500">Gerar novo</button>
                                </footer>
                            </div>
                        </x-modal>
                    @endif

                    @if ($noticeLocked)
                        <x-nexus.alert tone="info">Este aviso já foi marcado como enviado. Gere um rascunho novo para outro envio; o envio anterior permanece no histórico.</x-nexus.alert>
                    @endif

                    @if ($targetGroups !== [])
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-900/60">
                            <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Enviar para (só orientação — não vai na mensagem)') }}</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($targetGroups as $groupName)
                                    <span class="inline-flex min-h-9 items-center rounded-lg bg-white px-2.5 text-xs font-semibold text-slate-800 ring-1 ring-slate-200 dark:bg-slate-950 dark:text-slate-100 dark:ring-slate-700">{{ $groupName }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div
                        x-data="{
                            copied: false,
                            hint: '',
                            // wa.me redireciona e corrompe emoji (4 bytes → U+FFFD).
                            // api.whatsapp.com/send mantém 📝📍👔 na query string.
                            waBase: 'https://api.whatsapp.com/send/',
                            // Limite prático de URL (navegador); acima disso, copia + cola.
                            maxEncoded: 4000,
                            text() { return (this.$refs.waBody?.value ?? '').replace(/\uFFFD/g, '').trim(); },
                            async copy() {
                                const t = this.text();
                                if (!t) return false;
                                try {
                                    await navigator.clipboard.writeText(t);
                                } catch (e) {
                                    this.$refs.waBody.focus();
                                    this.$refs.waBody.select();
                                    document.execCommand('copy');
                                }
                                this.copied = true;
                                this.hint = 'Texto copiado.';
                                setTimeout(() => { this.copied = false; }, 2500);
                                return true;
                            },
                            async openWa() {
                                const t = this.text();
                                if (!t) return;
                                const encoded = encodeURIComponent(t);
                                if (encoded.length <= this.maxEncoded) {
                                    window.open(this.waBase + '?text=' + encoded, '_blank', 'noopener,noreferrer');
                                    this.hint = '';
                                    return;
                                }
                                await this.copy();
                                this.hint = 'Mensagem muito longa para a URL: texto copiado. No WhatsApp, cole com Ctrl+V.';
                                window.open(this.waBase, '_blank', 'noopener,noreferrer');
                            }
                        }"
                    >
                        <label for="wa-body" class="text-xs font-semibold text-slate-500">Texto</label>
                        <textarea
                            id="wa-body"
                            x-ref="waBody"
                            wire:model="body_final"
                            rows="14"
                            @disabled($noticeLocked)
                            class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950"
                        ></textarea>
                        <p class="mt-1 text-xs text-slate-500">No WhatsApp, <span class="font-semibold">*texto*</span> fica em negrito. O botão usa a API oficial (<span class="font-mono">api.whatsapp.com</span>), não <span class="font-mono">wa.me</span>, para os emoji não virarem losango na URL.</p>
                        <p x-show="hint" x-text="hint" class="mt-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300" x-cloak></p>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <button
                                type="button"
                                class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-800 shadow-sm hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100"
                                @click="copy()"
                            >
                                <span x-text="copied ? 'Copiado' : 'Copiar'"></span>
                            </button>

                            <button
                                type="button"
                                class="inline-flex min-h-11 items-center rounded-xl bg-primary-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-700"
                                @click="openWa()"
                            >Abrir no WhatsApp</button>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 pt-4 dark:border-slate-800">
                        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Histórico (últimos 10)</div>
                        <div class="mt-2 space-y-2">
                            @forelse ($history as $h)
                                <details class="rounded-xl border border-slate-200 p-3 text-xs dark:border-slate-800">
                                    <summary class="flex min-h-11 cursor-pointer items-center justify-between gap-2">
                                        <span class="font-semibold text-slate-800 dark:text-slate-100">{{ $h->statusLabel() }}</span>
                                        <span class="text-slate-500">
                                            @if ($h->isSentManual() && $h->sent_at)
                                                {{ $h->sent_at->timezone($tz)->format('d/m/Y H:i') }}
                                                @if ($h->sender) · {{ $h->sender->name }} @endif
                                            @else
                                                {{ $h->created_at->timezone($tz)->format('d/m/Y H:i') }}
                                            @endif
                                        </span>
                                    </summary>
                                    @if (is_array($h->target_group_names) && $h->target_group_names !== [])
                                        <p class="mt-2 text-slate-600 dark:text-slate-300">Grupos: {{ implode(', ', $h->target_group_names) }}</p>
                                    @endif
                                    <div class="mt-2 whitespace-pre-wrap text-slate-700 dark:text-slate-200">{{ $h->body_final }}</div>
                                </details>
                            @empty
                                <p class="text-xs text-slate-500">Sem histórico para este evento.</p>
                            @endforelse
                        </div>
                    </div>
                @endif
            </div>
        </x-ui.card>
    </div>
</div>
