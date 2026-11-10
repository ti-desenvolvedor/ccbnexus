@props(['tone' => 'info'])

@php
    $tones = [
        'success' => [
            'icon' => 'check',
            'role' => 'status',
            'swal' => 'success',
            'class' => 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-100',
            'iconClass' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-200',
        ],
        'warning' => [
            'icon' => 'alert',
            'role' => 'status',
            'swal' => 'warning',
            'class' => 'border-amber-200 bg-amber-50 text-amber-950 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-100',
            'iconClass' => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-100',
        ],
        'danger' => [
            'icon' => 'danger',
            'role' => 'alert',
            'swal' => 'danger',
            'class' => 'border-rose-200 bg-rose-50 text-rose-950 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-100',
            'iconClass' => 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-200',
        ],
        'info' => [
            'icon' => 'info',
            'role' => 'status',
            'swal' => 'info',
            'class' => 'border-slate-200 bg-slate-50 text-slate-800 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100',
            'iconClass' => 'bg-primary-50 text-primary-700 dark:bg-slate-800 dark:text-primary-200',
        ],
    ];
    $tone = array_key_exists($tone, $tones) ? $tone : 'info';
    $meta = $tones[$tone];
@endphp

<div
    role="{{ $meta['role'] }}"
    {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-xl border px-4 py-3 text-sm leading-relaxed '.$meta['class']]) }}
>
    <span class="nexus-swal-icon nexus-swal-icon--{{ $meta['swal'] }} inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $meta['iconClass'] }}">
        <x-nexus.glyph :name="$meta['icon']" class="h-5 w-5" />
    </span>
    <div class="min-w-0 flex-1 pt-1.5">{{ $slot }}</div>
</div>
