@php
    $dot = [
        'success' => 'bg-emerald-500 text-emerald-500',
        'warning' => 'bg-amber-500 text-amber-500',
        'danger' => 'bg-rose-500 text-rose-500',
        'neutral' => 'bg-slate-400 text-slate-400',
        'info' => 'bg-primary-500 text-primary-500',
    ];
    $lastId = $steps->last()?->id;
@endphp

<aside class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900" aria-labelledby="import-timeline-title">
    <div class="flex items-baseline justify-between gap-3">
        <h2 id="import-timeline-title" class="text-sm font-semibold text-slate-900 dark:text-slate-100">Linha do tempo</h2>
        <span class="text-xs text-slate-500 dark:text-slate-400">{{ $batch->created_at->format('d/m/Y') }}</span>
    </div>

    <ol class="relative mt-4 space-y-4 before:absolute before:bottom-2 before:left-[5px] before:top-2 before:w-px before:bg-slate-200 dark:before:bg-slate-800">
        @foreach ($steps as $item)
            <li wire:key="import-step-{{ $item->id }}" class="import-timeline-item relative flex gap-3 pl-0">
                <span @class([
                    'relative z-10 mt-1.5 inline-flex h-[11px] w-[11px] shrink-0 rounded-full ring-4 ring-white dark:ring-slate-900',
                    $dot[$item->tone] ?? $dot['info'],
                    'import-live-dot' => $item->id === $lastId && $batch->isProcessing(),
                ])></span>
                <div class="min-w-0">
                    <p class="text-sm leading-snug text-slate-800 dark:text-slate-100">{{ $item->message }}</p>
                    <time class="import-figures text-xs text-slate-500 dark:text-slate-400" datetime="{{ $item->created_at?->toIso8601String() }}">{{ $item->created_at?->format('H:i:s') }}</time>
                </div>
            </li>
        @endforeach
    </ol>

    <dl class="mt-5 space-y-1.5 border-t border-slate-200 pt-4 text-xs dark:border-slate-800">
        <div class="flex justify-between gap-3">
            <dt class="text-slate-500 dark:text-slate-400">Arquivo</dt>
            <dd class="min-w-0 truncate font-medium text-slate-800 dark:text-slate-200" title="{{ $batch->original_name }}">{{ $batch->original_name }}</dd>
        </div>
        <div class="flex justify-between gap-3">
            <dt class="text-slate-500 dark:text-slate-400">Enviado por</dt>
            <dd class="font-medium text-slate-800 dark:text-slate-200">{{ $batch->user?->name }}</dd>
        </div>
        <div class="flex justify-between gap-3">
            <dt class="text-slate-500 dark:text-slate-400">Âmbito</dt>
            <dd class="min-w-0 truncate font-medium text-slate-800 dark:text-slate-200">{{ $batch->regional?->name }}{{ $batch->administration ? ' · '.$batch->administration->name : '' }}</dd>
        </div>
        @if ($batch->confirmed_at)
            <div class="flex justify-between gap-3">
                <dt class="text-slate-500 dark:text-slate-400">Confirmado</dt>
                <dd class="font-medium text-slate-800 dark:text-slate-200">{{ $batch->confirmer?->name }} · {{ $batch->confirmed_at->format('d/m H:i') }}</dd>
            </div>
        @endif
        @if ($batch->justification)
            <div class="pt-1">
                <dt class="text-slate-500 dark:text-slate-400">Justificativa</dt>
                <dd class="mt-0.5 text-slate-800 dark:text-slate-200">{{ $batch->justification }}</dd>
            </div>
        @endif
    </dl>
</aside>
