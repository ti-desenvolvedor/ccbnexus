@php
    $isSeries = $deletion->isSeries($event);
    $checked = in_array($event->id, array_map('intval', $selected), true);
@endphp
<li wire:key="bulk-row-{{ $event->id }}" @class([
    'flex items-start gap-3 px-4 py-3',
    'bg-red-50 dark:bg-red-950/30' => $checked,
    'bg-emerald-50/60 dark:bg-emerald-950/20' => $role === 'keep',
])>
    @if ($selectable)
        <input
            id="bulk-event-{{ $event->id }}"
            type="checkbox"
            wire:model.live="selected"
            value="{{ $event->id }}"
            class="mt-1 h-5 w-5 shrink-0 rounded border-slate-300 text-red-600 focus:ring-red-500"
        />
    @else
        <span class="mt-1 inline-flex h-5 w-5 shrink-0" aria-hidden="true"></span>
    @endif
    <label @if ($selectable) for="bulk-event-{{ $event->id }}" @endif class="min-w-0 flex-1 {{ $selectable ? 'cursor-pointer' : '' }}">
        <span class="flex flex-wrap items-center gap-1.5">
            <span class="text-sm font-semibold tabular-nums text-slate-900 dark:text-slate-100">{{ $event->starts_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ $statusTone($event) }}">{{ $event->statusLabel() }}</span>
            @if ($isSeries)
                <span class="inline-flex rounded-full bg-primary-50 px-2 py-0.5 text-xs font-semibold text-primary-700 dark:bg-primary-950 dark:text-primary-200">
                    {{ __('Série') }}@if ($event->occurrences_count) · {{ $event->occurrences_count + 1 }} {{ __('datas') }}@endif
                </span>
            @endif
            @if ($role === 'keep')
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">
                    <x-nexus.glyph name="check" class="h-3.5 w-3.5" />
                    {{ __('Fica') }}
                </span>
            @elseif ($role === 'extra')
                <span class="inline-flex rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800">{{ __('Duplicado') }}</span>
            @elseif ($role === 'series')
                <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ __('Faz parte de uma série, não é excluído aqui') }}</span>
            @endif
        </span>
        <span class="mt-0.5 block truncate text-sm text-slate-800 dark:text-slate-100">{{ $event->title }}</span>
        <span class="block truncate text-xs text-slate-500 dark:text-slate-400">
            {{ $event->eventType?->name ?? __('Sem tipo') }}
            @if ($event->location) · {{ $event->location->name }} @endif
            · {{ __('cadastrado em') }} {{ $event->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}@if ($event->creator) {{ __('por') }} {{ $event->creator->name }}@endif
        </span>
    </label>
    <a href="{{ route('agenda.events.edit', $event->is_occurrence && $event->parent_event_id ? $event->parent_event_id : $event->id) }}" wire:navigate class="inline-flex min-h-11 shrink-0 items-center rounded-xl px-3 text-sm font-semibold text-primary-700 underline underline-offset-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-primary-300">{{ __('Abrir') }}</a>
</li>
