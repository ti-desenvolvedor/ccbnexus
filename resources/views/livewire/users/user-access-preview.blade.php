<div class="space-y-6" data-access-preview>
    @if ($preview['super_admin_note'])
        <x-nexus.alert tone="warning">{{ $preview['super_admin_note'] }}</x-nexus.alert>
    @endif

    <x-nexus.alert tone="info">{{ $preview['scope_note'] }}</x-nexus.alert>

    <x-ui.card title="Telas e ações">
        <p class="text-sm text-slate-600 dark:text-slate-300">
            {{ $preview['open_screen_count'] }} {{ $preview['open_screen_count'] === 1 ? 'tela abre' : 'telas abrem' }} para esta conta.
            O menu lateral pode esconder um atalho mesmo quando a tela ainda abre pela permissão.
        </p>

        <div class="mt-5 space-y-6">
            @foreach (collect($preview['screens'])->groupBy('group') as $group => $screens)
                <section>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $group }}</h2>
                    <ul class="mt-2 divide-y divide-slate-200 rounded-xl border border-slate-200 dark:divide-slate-800 dark:border-slate-800">
                        @foreach ($screens as $screen)
                            <li class="space-y-2 p-3" data-screen="{{ $screen['id'] }}" data-open="{{ $screen['open'] ? '1' : '0' }}">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $screen['label'] }}</p>
                                    @if ($screen['open'])
                                        <span class="rounded-lg bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-100">Abre</span>
                                    @else
                                        <span class="rounded-lg bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700 dark:bg-slate-900 dark:text-slate-200">Não abre</span>
                                    @endif
                                </div>
                                @if ($screen['open'] && ! $screen['sidebar'])
                                    <p class="text-xs text-slate-600 dark:text-slate-300">A tela pode abrir, mas o menu lateral não mostra este atalho para esta conta.</p>
                                @endif
                                @if ($screen['note'])
                                    <p class="text-xs text-slate-600 dark:text-slate-300">{{ $screen['note'] }}</p>
                                @endif
                                @if ($screen['open'])
                                    <ul class="flex flex-wrap gap-2">
                                        @foreach ($screen['actions'] as $action)
                                            <li
                                                data-action="{{ $action['key'] }}"
                                                data-allowed="{{ $action['allowed'] ? '1' : '0' }}"
                                                class="rounded-lg border px-2 py-1 text-xs font-medium {{ $action['allowed'] ? 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-100' : 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300' }}"
                                            >
                                                {{ $action['label'] }}{{ $action['allowed'] ? '' : ' — não' }}
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </x-ui.card>

    <x-ui.card title="Permissões">
        @if ($preview['roles'] !== [])
            <p class="text-sm text-slate-600 dark:text-slate-300">Papéis: {{ implode(', ', $preview['roles']) }}</p>
        @else
            <p class="text-sm text-slate-600 dark:text-slate-300">Sem papel atribuído.</p>
        @endif

        @if ($preview['permissions'] === [])
            <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">Nenhuma permissão Spatie nesta conta. Super-administrador, se marcado, continua com acesso pela marca.</p>
        @else
            <ul class="mt-3 divide-y divide-slate-200 rounded-xl border border-slate-200 dark:divide-slate-800 dark:border-slate-800">
                @foreach ($preview['permissions'] as $permission)
                    <li class="flex flex-col gap-1 p-3 sm:flex-row sm:items-center sm:justify-between" data-permission="{{ $permission['name'] }}">
                        <div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $permission['label'] }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $permission['name'] }}</p>
                        </div>
                        <p class="text-xs text-slate-600 dark:text-slate-300">{{ implode(' · ', $permission['sources']) }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>

    <x-ui.card title="Âmbito">
        <dl class="grid gap-3 sm:grid-cols-3">
            <div>
                <dt class="text-xs font-semibold text-slate-600 dark:text-slate-400">Regional</dt>
                <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $preview['home']['regional'] ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-slate-600 dark:text-slate-400">Administração</dt>
                <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $preview['home']['administration'] ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-slate-600 dark:text-slate-400">Casa de oração</dt>
                <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $preview['home']['prayer_house'] ?: '—' }}</dd>
            </div>
        </dl>

        <h2 class="mt-5 text-sm font-semibold text-slate-900 dark:text-slate-100">Atribuições escopadas</h2>
        @if ($preview['assignments'] === [] && $preview['hidden_assignment_count'] === 0)
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Sem atribuições escopadas. Sem elas, o sistema usa o vínculo da casa (regional, administração ou casa de oração).</p>
        @else
            <ul class="mt-2 divide-y divide-slate-200 rounded-xl border border-slate-200 dark:divide-slate-800 dark:border-slate-800">
                @foreach ($preview['assignments'] as $assignment)
                    <li class="p-3 text-sm">
                        <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $assignment['role'] ?: 'Sem papel no atalho' }} · {{ $assignment['regional'] }}</p>
                        <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                            {{ $assignment['administration'] ?: 'Nível regional' }}
                            · tipos: {{ $assignment['event_types'] === [] ? 'todos' : implode(', ', $assignment['event_types']) }}
                        </p>
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($preview['hidden_assignment_count'] > 0)
            <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">
                {{ $preview['hidden_assignment_count'] === 1 ? 'Há 1 atribuição' : 'Há '.$preview['hidden_assignment_count'].' atribuições' }}
                fora das regionais que você gere. O detalhe fica com o super-administrador.
            </p>
        @endif
    </x-ui.card>
</div>
