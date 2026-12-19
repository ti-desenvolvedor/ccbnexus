<div class="space-y-4">
    <div class="flex flex-wrap items-center gap-2">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Pesquisar eventos…" class="w-full max-w-md rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-950" />
        <a href="{{ route('agenda.events.index') }}" wire:navigate class="text-sm font-semibold text-primary-600 hover:underline">{{ __('Voltar') }}</a>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <x-ui.card>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase dark:bg-slate-900">
                        <tr>
                            <th class="px-4 py-3">Evento</th>
                            <th class="px-4 py-3">Início</th>
                            <th class="px-4 py-3 text-right">{{ __('Ações') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($events as $e)
                            <tr wire:key="wa-ev-{{ $e->id }}">
                                <td class="px-4 py-3">
                                    <div class="font-medium">{{ $e->title }}</div>
                                    <div class="text-xs text-slate-500">{{ $e->eventType?->name }} @if($e->regional) · {{ $e->regional->name }} @endif</div>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $e->starts_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 text-right">
                                    <x-ui.button size="sm" type="button" wire:click="openEditor({{ $e->id }})">Gerar / editar</x-ui.button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-8 text-center text-slate-500">Sem eventos com WhatsApp ativo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $events->links() }}</div>
        </x-ui.card>

        <x-ui.card>
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <div class="text-sm font-semibold text-slate-800 dark:text-slate-100">Editor</div>
                    @if ($selected_event_id)
                        <div class="text-xs text-slate-500">Evento #{{ $selected_event_id }}</div>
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
                            @if ($active_notice_id)
                                <x-ui.button size="sm" type="button" x-data x-on:click="$dispatch('open-modal', 'wa-regenerate-draft')">Gerar rascunho</x-ui.button>
                            @else
                                <x-ui.button size="sm" type="button" wire:click="generate">Gerar rascunho</x-ui.button>
                            @endif
                            @if ($active_notice_id)
                                <x-ui.button size="sm" type="button" variant="secondary" wire:click="saveDraft">Guardar rascunho</x-ui.button>
                                <x-ui.button size="sm" type="button" variant="secondary" wire:click="markSent">Marcar enviado</x-ui.button>
                            @else
                                <x-ui.button size="sm" type="button" variant="secondary" wire:click="saveDraft" disabled>Guardar rascunho</x-ui.button>
                                <x-ui.button size="sm" type="button" variant="secondary" wire:click="markSent" disabled>Marcar enviado</x-ui.button>
                            @endif
                        </div>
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
                                    <button type="button" wire:click="generate" x-on:click="$dispatch('close')" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-rose-600 px-4 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">Gerar novo</button>
                                </footer>
                            </div>
                        </x-modal>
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
                        <label class="text-xs font-semibold text-slate-500">Texto</label>
                        <textarea
                            x-ref="waBody"
                            wire:model="body_final"
                            rows="14"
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
                                <div class="rounded-xl border border-slate-200 p-3 text-xs dark:border-slate-800">
                                    <div class="flex items-center justify-between">
                                        <div class="font-semibold">{{ $h->status }}</div>
                                        <div class="text-slate-500">{{ $h->created_at->format('d/m/Y H:i') }}</div>
                                    </div>
                                    <div class="mt-2 whitespace-pre-wrap text-slate-700 dark:text-slate-200">{{ \Illuminate\Support\Str::limit($h->body_final, 240) }}</div>
                                </div>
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

