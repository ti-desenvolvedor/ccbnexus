@php
    $items = [
        1 => ['Enviar planilha', 'Modelo .xlsx ou .csv'],
        2 => ['Ler e validar', 'Na fila, linha a linha'],
        3 => ['Revisar e decidir', 'Prévia e conflitos'],
        4 => ['Importar', 'Gravação e registro'],
    ];
    $failed = in_array($batch?->status, ['failed', 'cancelled'], true);
    $done = $batch?->status === 'completed';
@endphp

<ol class="grid grid-cols-4 gap-2" aria-label="Etapas da importação" data-tour="import-steps">
    @foreach ($items as $n => [$label, $hint])
        @php
            $isDone = $n < $step || ($done && $n === 4);
            $isCurrent = $n === $step && ! $done;
        @endphp
        <li class="min-w-0" @if ($isCurrent) aria-current="step" @endif>
            <div @class([
                'h-1 rounded-full transition-colors duration-500',
                'bg-primary-600' => $isDone,
                'bg-primary-300 dark:bg-primary-700' => $isCurrent && ! $failed,
                'bg-rose-400' => $isCurrent && $failed,
                'bg-slate-200 dark:bg-slate-800' => ! $isDone && ! $isCurrent,
            ])></div>
            <div class="mt-2 flex items-start gap-2">
                <span @class([
                    'mt-px inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold import-figures',
                    'bg-primary-600 text-white' => $isDone,
                    'bg-white text-primary-700 ring-2 ring-primary-500 dark:bg-slate-950 dark:text-primary-300' => $isCurrent && ! $failed,
                    'bg-rose-600 text-white' => $isCurrent && $failed,
                    'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' => ! $isDone && ! $isCurrent,
                ])>
                    @if ($isDone)
                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="3" stroke-linecap="round" stroke-linejoin="round" d="M5 12.5l4.5 4.5L19 7.5" /></svg>
                    @else
                        {{ $n }}
                    @endif
                </span>
                <span class="min-w-0">
                    <span @class([
                        'block truncate text-sm font-semibold',
                        'text-slate-900 dark:text-slate-100' => $isDone || $isCurrent,
                        'text-slate-500 dark:text-slate-400' => ! $isDone && ! $isCurrent,
                    ])>{{ $label }}</span>
                    <span class="hidden truncate text-xs text-slate-500 sm:block dark:text-slate-400">{{ $hint }}</span>
                </span>
            </div>
        </li>
    @endforeach
</ol>
