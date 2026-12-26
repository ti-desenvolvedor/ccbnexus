@props([
    'item',
    'section' => '',
    'introListSections' => [],
    'altMonth' => false,
    'rich' => false,
    'variant' => 'card', // card | row
])

@php
    $p = $item->payload ?? [];
    $pending = ($p['status'] ?? null) === 'pending_approval';
    $hidden = ! $item->is_visible;
    $rowTone = match (true) {
        $hidden => 'border-l-4 border-l-red-500 bg-red-50 dark:bg-red-950/40',
        $altMonth => 'bg-slate-100 dark:bg-slate-800/80',
        default => 'bg-white dark:bg-slate-950',
    };
    $toggleClass = $hidden
        ? 'border-red-600 bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-500 dark:border-red-500 dark:bg-red-600'
        : 'border-slate-200 bg-white text-slate-800 hover:bg-slate-50 focus-visible:ring-primary-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100';
    $itemLabel = ! empty($p['date'])
        ? trim(($p['date'] ?? '').' '.($p['weekday'] ?? '').' '.($p['time'] ?? '')).' · '.\App\Services\BaptismListReportBuilder::withoutRepeatedCity($p['location_label'] ?? $p['title'] ?? '')
        : (string) ($p['title'] ?? '');
    $itemLabel = \Illuminate\Support\Str::limit(trim(strip_tags($itemLabel !== '' ? $itemLabel : ($p['description'] ?? ''))), 140);
    $confirmToggle = '$dispatch(\'baptism-visibility\', '.\Illuminate\Support\Js::from([
        'method' => 'toggleItem',
        'args' => [$item->id],
        'hide' => ! $hidden,
        'kind' => 'item',
        'label' => $itemLabel,
    ]).')';
    $hiddenBadge = 'inline-flex items-center gap-1 rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-800 dark:bg-red-950 dark:text-red-200';
@endphp

@if ($variant === 'card')
    <article
        wire:key="baptism-item-card-{{ $item->id }}"
        class="space-y-3 rounded-xl border p-4 {{ $rowTone }} {{ $hidden ? 'border-red-300 dark:border-red-800' : 'border-slate-200 dark:border-slate-700' }}"
    >
        <div class="min-w-0 space-y-1 text-sm leading-relaxed text-slate-800 dark:text-slate-100">
            @if ($hidden)
                <span class="{{ $hiddenBadge }}">
                    <x-nexus.glyph name="eye-off" class="h-3.5 w-3.5" />
                    {{ __('Oculto') }}
                </span>
            @endif
            <div @class(['space-y-1', 'opacity-60' => $hidden])>
            @if ($pending)
                <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-950 dark:bg-amber-950 dark:text-amber-100">Para aprovar</span>
            @endif
            @if ($rich)
                <div class="[&_b]:font-bold [&_em]:italic [&_i]:italic [&_ol]:list-decimal [&_ol]:pl-4 [&_strong]:font-bold [&_u]:underline [&_ul]:my-0.5 [&_ul]:list-disc [&_ul]:pl-4">
                    {!! \App\Support\SimpleRichText::toHtml($p['description'] ?? $p['title'] ?? '') !!}
                </div>
            @elseif (in_array($section, $introListSections, true))
                <p class="font-semibold tabular-nums">{{ $p['date'] ?? '' }} {{ $p['weekday'] ?? '' }} {{ $p['time'] ?? '' }}</p>
                <p>{{ \App\Services\BaptismListReportBuilder::withoutRepeatedCity($p['location_label'] ?? $p['title'] ?? '') }}
                    @include('reports.baptism-list.libras-icon', ['show' => ! empty($p['has_libras'])])
                </p>
            @elseif (! empty($p['date']))
                <p class="font-semibold tabular-nums">{{ $p['date'] }} {{ $p['weekday'] ?? '' }} {{ $p['time'] ?? '' }}</p>
                <p>{{ \App\Services\BaptismListReportBuilder::withoutRepeatedCity($p['location_label'] ?? $p['title'] ?? '') }}
                    @include('reports.baptism-list.libras-icon', ['show' => ! empty($p['has_libras'])])
                </p>
                @if (($p['attendant'] ?? '') !== '')
                    <p class="text-slate-600 dark:text-slate-300">{{ $p['attendant'] }}</p>
                @endif
            @else
                <p class="font-semibold">{{ $p['title'] ?? '' }}</p>
                @if (($p['body'] ?? $p['description'] ?? '') !== '')
                    <p class="text-slate-600 dark:text-slate-300">{{ \Illuminate\Support\Str::limit(strip_tags($p['body'] ?? $p['description'] ?? ''), 160) }}</p>
                @endif
            @endif
            </div>
        </div>
        <button
            type="button"
            x-data
            x-on:click="{{ $confirmToggle }}"
            @if (auth()->user()?->canMaintainSecretaria()) data-tour="baptism-item-toggle" @endif
            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 {{ $toggleClass }}"
        >
            <x-nexus.glyph :name="$hidden ? 'eye' : 'eye-off'" class="h-4 w-4" />
            {{ $hidden ? __('Mostrar') : __('Ocultar') }}
        </button>
    </article>
@else
    <li
        wire:key="baptism-item-row-{{ $item->id }}"
        class="flex items-start justify-between gap-3 border-b border-slate-200 px-3 py-2.5 last:border-b-0 dark:border-slate-700 {{ $rowTone }}"
    >
        <div class="min-w-0 text-sm leading-relaxed text-slate-800 dark:text-slate-100">
            @if ($hidden)
                <span class="{{ $hiddenBadge }} mb-1">
                    <x-nexus.glyph name="eye-off" class="h-3.5 w-3.5" />
                    {{ __('Oculto') }}
                </span>
            @endif
            <div @class(['opacity-60' => $hidden])>
            @if ($pending)
                <span class="mb-1 inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-950 dark:bg-amber-950 dark:text-amber-100">Para aprovar</span>
            @endif
            @if ($rich)
                <div class="[&_b]:font-bold [&_em]:italic [&_i]:italic [&_ol]:list-decimal [&_ol]:pl-4 [&_strong]:font-bold [&_u]:underline [&_ul]:my-0.5 [&_ul]:list-disc [&_ul]:pl-4">
                    {!! \App\Support\SimpleRichText::toHtml($p['description'] ?? $p['title'] ?? '') !!}
                </div>
            @elseif (in_array($section, $introListSections, true))
                <span class="font-semibold tabular-nums">{{ $p['date'] ?? '' }} {{ $p['weekday'] ?? '' }} {{ $p['time'] ?? '' }}</span>
                · {{ \App\Services\BaptismListReportBuilder::withoutRepeatedCity($p['location_label'] ?? $p['title'] ?? '') }}
                @include('reports.baptism-list.libras-icon', ['show' => ! empty($p['has_libras'])])
            @elseif (! empty($p['date']))
                <span class="font-semibold tabular-nums">{{ $p['date'] }} {{ $p['weekday'] ?? '' }} {{ $p['time'] ?? '' }}</span>
                · {{ \App\Services\BaptismListReportBuilder::withoutRepeatedCity($p['location_label'] ?? $p['title'] ?? '') }}
                @include('reports.baptism-list.libras-icon', ['show' => ! empty($p['has_libras'])])
                · {{ $p['attendant'] ?? '' }}
            @else
                <span class="font-semibold">{{ $p['title'] ?? '' }}</span>
                <span class="mt-0.5 block text-slate-600 dark:text-slate-300">{{ \Illuminate\Support\Str::limit(strip_tags($p['body'] ?? $p['description'] ?? ''), 160) }}</span>
            @endif
            </div>
        </div>
        <button
            type="button"
            x-data
            x-on:click="{{ $confirmToggle }}"
            @if (auth()->user()?->canMaintainSecretaria()) data-tour="baptism-item-toggle" @endif
            class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-xl border px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 {{ $toggleClass }}"
        >
            <x-nexus.glyph :name="$hidden ? 'eye' : 'eye-off'" class="h-4 w-4" />
            {{ $hidden ? __('Mostrar') : __('Ocultar') }}
        </button>
    </li>
@endif
