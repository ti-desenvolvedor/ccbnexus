@php
    $current = $flags[$field] ?? 'keep';
    $optBtn = 'inline-flex min-h-11 items-center justify-center rounded-lg px-3 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500';
    $optOn = 'bg-primary-600 text-white shadow-sm';
    $optOff = 'text-slate-600 hover:bg-white/60 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/60 dark:hover:text-slate-100';
@endphp
<div role="radiogroup" aria-labelledby="flag-{{ $field }}" class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
    <span id="flag-{{ $field }}" class="text-sm text-slate-800 dark:text-slate-100">{{ $label }}</span>
    <span class="inline-grid grid-cols-3 gap-1 rounded-xl border border-slate-200 bg-slate-100 p-1 dark:border-slate-800 dark:bg-slate-900">
        @foreach (['keep' => 'Manter', 'yes' => 'Sim', 'no' => 'Não'] as $value => $text)
            <button
                type="button"
                role="radio"
                aria-checked="{{ $current === $value ? 'true' : 'false' }}"
                wire:click="setFlag('{{ $field }}', '{{ $value }}')"
                class="{{ $optBtn }} {{ $current === $value ? $optOn : $optOff }}"
            >{{ $text }}</button>
        @endforeach
    </span>
</div>
