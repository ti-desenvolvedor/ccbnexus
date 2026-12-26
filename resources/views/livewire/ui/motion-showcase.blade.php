@php
    $rows = [
        'submit' => ['Carregando que vira um check', 'Salvar qualquer formulário: o mesmo círculo que gira se fecha em check quando o servidor responde.'],
        'hold' => ['Segura para confirmar', 'Ações destrutivas sem janela de confirmação: a cor enche enquanto o dedo fica no botão.'],
        'slide' => ['Arrasta para confirmar', 'Confirmações no telemóvel que não podem sair por toque acidental. No teclado, Enter confirma.'],
        'code' => ['Treme quando o código está errado', 'Códigos de verificação. Para testar, o código certo é '.\App\Livewire\Ui\MotionShowcase::DEMO_CODE.'.'],
        'heart' => ['Coração que pula com uma vibradinha', 'Favoritar ou fixar. No telemóvel o aparelho vibra de leve.'],
        'grow' => ['Cresce e vira a próxima tela', 'Passo seguinte de um fluxo: o botão se expande até ocupar a tela e a página seguinte abre.'],
        'copy' => ['Mostra "Copiado" por 1 segundo e volta', 'Links, textos do WhatsApp, códigos.'],
        'why' => ['Botão cinza que explica por que está cinza', 'Ação indisponível: ao passar o mouse, focar ou tocar, aparece o motivo.'],
        'dial' => ['Botão de mais que abre 3 ações', 'Atalhos de criação. Esc fecha e devolve o foco ao botão.'],
        'switch' => ['Interruptor que desliza com um quiquezinho', 'Preferências liga/desliga, ligado a uma propriedade Livewire.'],
        'glass' => ['Botão de vidro líquido', 'Sobre fotos ou fundos coloridos. A refração aparece em navegadores Chromium; nos outros fica o vidro fosco.'],
    ];
@endphp

<div class="mx-auto max-w-4xl">
    <div class="divide-y divide-slate-200 overflow-visible rounded-2xl border border-slate-200 bg-white dark:divide-slate-800 dark:border-slate-800 dark:bg-slate-950">
        @foreach ($rows as $key => [$title, $hint])
            <section class="grid gap-4 p-5 sm:p-6 md:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)] md:items-center" aria-labelledby="motion-{{ $key }}">
                <div class="min-w-0">
                    <h2 id="motion-{{ $key }}" class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ $title }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $hint }}</p>
                </div>

                <div class="flex min-h-[4.5rem] flex-wrap items-center gap-3 md:justify-end">
                    @switch($key)
                        @case('submit')
                            <x-motion.submit-check action="save" />
                            @break

                        @case('hold')
                            <x-motion.hold-confirm action="confirmHold" label="Segure para excluir" done-label="Excluído" />
                            @break

                        @case('slide')
                            <x-motion.slide-confirm action="confirmSlide" />
                            @break

                        @case('code')
                            <x-motion.code-input action="verifyCode" label="Código de 4 dígitos" />
                            @break

                        @case('heart')
                            <x-motion.heart action="toggleFavorite" :active="$favorite" label="Favoritar esta tela" />
                            <span class="text-sm text-slate-600 dark:text-slate-300">{{ $favorite ? 'Nos favoritos' : 'Fora dos favoritos' }}</span>
                            @break

                        @case('grow')
                            <x-motion.grow-next :href="route('dashboard')">Ir para o painel</x-motion.grow-next>
                            @break

                        @case('copy')
                            <input id="motion-copy-source" type="text" readonly value="{{ url('/lista/revisao/exemplo') }}" class="min-h-11 w-full min-w-0 flex-1 rounded-xl border-slate-200 bg-slate-50 text-sm text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 sm:w-auto" aria-label="Link de exemplo" />
                            <x-motion.copy-button from="#motion-copy-source" />
                            @break

                        @case('why')
                            <x-motion.disabled-reason disabled reason="A lista só pode ser aprovada depois de pelo menos uma pessoa verificada.">Aprovar lista</x-motion.disabled-reason>
                            <x-motion.disabled-reason>Aprovar lista</x-motion.disabled-reason>
                            @break

                        @case('dial')
                            <div class="flex min-h-[14rem] items-end">
                                <x-motion.speed-dial :actions="[
                                    ['label' => 'Novo evento', 'href' => route('agenda.events.create'), 'icon' => 'calendar'],
                                    ['label' => 'Nova reserva de sala', 'href' => route('infrastructure.room-reservations.create'), 'icon' => 'clock'],
                                    ['label' => 'Ver aprovações', 'href' => route('agenda.approvals.index'), 'icon' => 'check'],
                                ]" />
                            </div>
                            @break

                        @case('switch')
                            <x-motion.switch wire:model.live="notifications" label="Avisos por e-mail" :description="$notifications ? 'Ligado' : 'Desligado'" :checked="$notifications" class="w-full max-w-xs" />
                            @break

                        @case('glass')
                            <div class="relative grid w-full max-w-sm place-items-center overflow-hidden rounded-2xl bg-[repeating-linear-gradient(115deg,rgb(var(--color-primary-700))_0_14px,rgb(var(--color-primary-500))_14px_28px)] p-8">
                                <span class="pointer-events-none absolute inset-x-0 top-3 select-none text-center text-4xl font-black tracking-tight text-white/30" aria-hidden="true">CCB Nexus</span>
                                <x-motion.glass-button>Continuar</x-motion.glass-button>
                            </div>
                            @break
                    @endswitch
                </div>
            </section>
        @endforeach
    </div>

    @if ($lastConfirmation)
        <p class="mt-4 text-sm text-slate-600 dark:text-slate-300" role="status">Última confirmação recebida pelo servidor: {{ $lastConfirmation }}.</p>
    @endif
</div>
