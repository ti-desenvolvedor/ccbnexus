@php
    $applying = $batch->status === 'applying';
    $running = $batch->isProcessing();
    $percent = max(0, min(100, (int) $batch->progress));
    $title = match ($batch->status) {
        'uploaded' => 'Planilha na fila',
        'parsing' => 'Lendo e validando a planilha',
        'applying' => 'Gravando na agenda',
        default => $batch->statusLabel(),
    };
    $detail = match ($batch->status) {
        'uploaded' => 'O processamento começa em instantes.',
        'parsing' => number_format($batch->processed_rows, 0, ',', '.').' de '.number_format($batch->total_rows, 0, ',', '.').' linhas verificadas',
        'applying' => number_format($batch->applied_rows, 0, ',', '.').' de '.number_format($batch->apply_total, 0, ',', '.').' eventos gravados',
        default => '',
    };
@endphp

<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 dark:border-slate-800 dark:bg-slate-900" aria-live="polite">
    <div class="flex items-end justify-between gap-4">
        <div class="min-w-0">
            <h2 class="flex items-center gap-2.5 text-base font-semibold text-slate-900 dark:text-slate-100">
                @if ($running)
                    <span class="import-live-dot relative inline-flex h-2.5 w-2.5 rounded-full bg-primary-500 text-primary-500"></span>
                @endif
                {{ $title }}
            </h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $detail }}</p>
        </div>
        <p class="import-figures shrink-0 text-4xl font-bold tracking-tight text-slate-900 dark:text-slate-50">
            {{ $percent }}<span class="text-xl font-semibold text-slate-400">%</span>
        </p>
    </div>

    <div class="mt-5 h-2.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
         role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}" aria-label="{{ $title }}">
        <div @class(['import-progress-fill h-full rounded-full bg-primary-600', 'is-running' => $running]) style="width: {{ max(2, $percent) }}%"></div>
    </div>

    @if (! $applying && $batch->total_rows > 0)
        <dl class="import-figures mt-5 grid grid-cols-3 divide-x divide-slate-200 text-sm dark:divide-slate-800">
            <div class="pr-3">
                <dt class="text-slate-500 dark:text-slate-400">Válidas</dt>
                <dd class="mt-0.5 text-lg font-semibold text-emerald-700 dark:text-emerald-300">{{ $counts['valid'] ?? 0 }}</dd>
            </div>
            <div class="px-3">
                <dt class="text-slate-500 dark:text-slate-400">Conflitos</dt>
                <dd class="mt-0.5 text-lg font-semibold text-amber-700 dark:text-amber-300">{{ $counts['conflict'] ?? 0 }}</dd>
            </div>
            <div class="pl-3">
                <dt class="text-slate-500 dark:text-slate-400">Com erro</dt>
                <dd class="mt-0.5 text-lg font-semibold text-rose-700 dark:text-rose-300">{{ $counts['invalid'] ?? 0 }}</dd>
            </div>
        </dl>
    @endif

    @if ($running)
        <p class="mt-5 text-xs text-slate-500 dark:text-slate-400">Pode sair desta tela: a importação continua e fica no histórico.</p>
    @endif
</section>
