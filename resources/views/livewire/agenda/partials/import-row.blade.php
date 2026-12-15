@php
    use App\Models\ImportRow;

    $d = $row->display ?? [];
    $isConflict = $row->status === ImportRow::STATUS_CONFLICT;
    $isInvalid = $row->status === ImportRow::STATUS_INVALID;
    $review = $mode === 'review';
    $expanded = $expandedRowId === $row->id;

    if ($review) {
        $left = $d['existing'] ?? null;
        $right = $d['incoming'] ?? [];
        $leftTitle = 'Na agenda hoje';
        $rightTitle = 'Na planilha';
    } else {
        $left = $row->before;
        $right = $row->after ?? [];
        $leftTitle = 'Antes';
        $rightTitle = 'Depois';
    }

    $statusChip = match (true) {
        $isInvalid => ['danger', 'Com erro'],
        $isConflict => ['warning', $row->conflictLabel()],
        default => ['success', 'Válida'],
    };
    $appliedChip = match ($row->applied_action) {
        'created' => ['success', 'Criado'],
        'updated' => ['info', 'Substituído'],
        'failed' => ['danger', 'Falhou'],
        'skipped' => ['neutral', 'Ignorado'],
        default => ['neutral', 'Na fila'],
    };
    $options = $review && $canReview ? $row->allowedResolutions() : [];
@endphp

<li wire:key="import-row-{{ $row->id }}" @class([
    'px-4 py-3.5 sm:px-5',
    'bg-amber-50/40 dark:bg-amber-950/10' => $review && $isConflict && $row->resolution === null,
])>
    <div class="grid gap-x-4 gap-y-2 md:grid-cols-[2.75rem_minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1.1fr)_auto] md:items-center">
        <span class="import-figures text-xs font-medium text-slate-400 dark:text-slate-500">L{{ $row->row_number }}</span>

        <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $d['title'] ?? '—' }}</p>
            <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                {{ $d['type'] ?? '' }}
                @if (! empty($d['key']))
                    <span class="text-slate-400">· {{ $d['key'] }}</span>
                @endif
            </p>
        </div>

        <div class="import-figures text-sm text-slate-700 dark:text-slate-200">
            <span class="font-medium">{{ $d['weekday'] ?? '' }} {{ $d['date'] ?? '' }}</span>
            <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $d['time'] ?? '' }}</span>
        </div>

        <div class="min-w-0 text-sm text-slate-700 dark:text-slate-200">
            <span class="block truncate">{{ ($d['place'] ?? '') !== '' ? $d['place'] : 'Sem local' }}</span>
            <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $d['administration'] ?? '' }}{{ ! empty($d['room']) ? ' · '.$d['room'] : '' }}</span>
        </div>

        <div class="flex flex-wrap items-center gap-2 md:justify-end">
            @if ($review)
                <x-nexus.chip :tone="$statusChip[0]">{{ $statusChip[1] }}</x-nexus.chip>
            @else
                <x-nexus.chip :tone="$appliedChip[0]">{{ $appliedChip[1] }}</x-nexus.chip>
                @if ($row->event_id && in_array($row->applied_action, ['created', 'updated'], true))
                    <a href="{{ route('agenda.events.edit', $row->event_id) }}" wire:navigate class="inline-flex min-h-11 items-center px-1 text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300">Abrir</a>
                @endif
            @endif
        </div>
    </div>

    @if (! empty($row->errors))
        <ul class="mt-2 space-y-0.5 text-sm text-rose-700 md:pl-[3.75rem] dark:text-rose-300">
            @foreach ($row->errors as $error)
                <li class="flex gap-1.5"><span aria-hidden="true">·</span>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @if (! empty($d['warnings']) && ! $isInvalid)
        <ul class="mt-2 space-y-0.5 text-xs text-amber-800 md:pl-[3.75rem] dark:text-amber-300">
            @foreach ($d['warnings'] as $warning)
                <li>{{ $warning }}</li>
            @endforeach
        </ul>
    @endif

    @if ($row->applied_action === 'failed' && $row->apply_error)
        <p class="mt-2 text-sm text-rose-700 md:pl-[3.75rem] dark:text-rose-300">{{ $row->apply_error }}</p>
    @endif

    @if ($review && ($options !== [] || $isConflict))
        <div class="mt-3 flex flex-col gap-2 md:flex-row md:items-center md:justify-between md:pl-[3.75rem]">
            <div class="min-w-0 text-xs text-slate-600 dark:text-slate-300">
                @if ($isConflict && ! empty($d['conflict_lock_reason']))
                    {{ $d['conflict_lock_reason'] }}
                @elseif ($isConflict)
                    Escolha o que fazer com o evento que já existe.
                @elseif ($isInvalid)
                    Esta linha será ignorada. Corrija para importar.
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($options !== [] && ! $isInvalid)
                    <div class="inline-flex rounded-xl bg-slate-100 p-1 dark:bg-slate-800" role="group" aria-label="Decisão da linha {{ $row->row_number }}">
                        @foreach ($options as $option)
                            <button type="button"
                                wire:click="resolve({{ $row->id }}, '{{ $option }}')"
                                wire:loading.attr="disabled"
                                aria-pressed="{{ $row->resolution === $option ? 'true' : 'false' }}"
                                @class([
                                    'min-h-9 rounded-lg px-3 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500',
                                    'bg-white text-slate-900 shadow-sm dark:bg-slate-950 dark:text-white' => $row->resolution === $option && $option !== 'replace',
                                    'bg-primary-600 text-white shadow-sm' => $row->resolution === $option && $option === 'replace',
                                    'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white' => $row->resolution !== $option,
                                ])>
                                {{ $option === 'create' && ! $isConflict ? 'Importar' : ImportRow::resolutionLabel($option) }}
                            </button>
                        @endforeach
                    </div>
                @endif
                @if ($left !== null)
                    <button type="button" wire:click="toggleCompare({{ $row->id }})" aria-expanded="{{ $expanded ? 'true' : 'false' }}"
                        class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">
                        {{ $expanded ? 'Fechar comparação' : 'Comparar' }}
                    </button>
                @endif
                @if ($canReview)
                    <button type="button" wire:click="openEdit({{ $row->id }})"
                        class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                        Editar
                    </button>
                @endif
            </div>
        </div>
    @elseif (! $review && $row->applied_action === 'updated' && $left !== null)
        <div class="mt-2 md:pl-[3.75rem]">
            <button type="button" wire:click="toggleCompare({{ $row->id }})" aria-expanded="{{ $expanded ? 'true' : 'false' }}"
                class="inline-flex min-h-11 items-center text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300">
                {{ $expanded ? 'Ocultar alterações' : 'Ver o que mudou' }}
            </button>
        </div>
    @endif

    @if ($expanded && $left !== null)
        <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 md:ml-[3.75rem] dark:border-slate-800">
            <div class="grid grid-cols-[7.5rem_1fr_1fr] bg-slate-50 text-xs font-semibold text-slate-600 dark:bg-slate-950 dark:text-slate-300">
                <span class="px-3 py-2"></span>
                <span class="px-3 py-2">{{ $leftTitle }}</span>
                <span class="px-3 py-2">{{ $rightTitle }}</span>
            </div>
            <dl class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                @foreach ($right as $label => $value)
                    @php $changed = (string) ($left[$label] ?? '') !== (string) $value; @endphp
                    <div class="grid grid-cols-[7.5rem_1fr_1fr]">
                        <dt class="px-3 py-2 text-xs font-medium text-slate-500 dark:text-slate-400">{{ $label }}</dt>
                        <dd class="min-w-0 break-words px-3 py-2 text-slate-700 dark:text-slate-300">{{ $left[$label] ?? '—' }}</dd>
                        <dd @class([
                            'min-w-0 break-words px-3 py-2',
                            'bg-primary-50 font-semibold text-primary-900 dark:bg-primary-900/30 dark:text-primary-100' => $changed,
                            'text-slate-700 dark:text-slate-300' => ! $changed,
                        ])>{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
            @if ($review && ! empty($d['existing_id']))
                <div class="border-t border-slate-200 px-3 py-2 text-right dark:border-slate-800">
                    <a href="{{ route('agenda.events.edit', $d['existing_id']) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300">Abrir o existente na agenda</a>
                </div>
            @endif
        </div>
    @endif
</li>
