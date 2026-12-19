@php
    $dayCount = max(1, count($weekDays));
    $minTablePx = max(720, 72 + ($dayCount * 110));
@endphp

@if ($result->entries()->isEmpty() && ! $periodHasHoliday)
    <x-nexus.empty-state
        title="Nenhum evento neste período"
        description="Ajuste a pesquisa, o tipo ou o canal, ou mude o período."
        :href="$canCreate ? route('agenda.events.create') : null"
        action-label="Novo evento"
    />
@else
<div class="w-full overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
    <table class="w-full table-fixed border-collapse text-xs" style="min-width: {{ $minTablePx }}px;">
        <caption class="sr-only">Calendário de eventos ({{ $dayCount }} dias)</caption>
        <colgroup>
            <col style="width: 4.5rem;" />
            @foreach ($weekDays as $day)
                <col />
            @endforeach
        </colgroup>
        <thead>
            <tr class="bg-slate-50 dark:bg-slate-900">
                <th class="sticky left-0 z-10 bg-slate-50 px-2 py-2 text-left dark:bg-slate-900">Hora</th>
                @foreach ($weekDays as $day)
                    <th class="px-1 py-2 text-center font-semibold {{ $day['isToday'] ? 'text-primary-700 dark:text-primary-300' : (! empty($day['isPast']) ? 'text-slate-400 dark:text-slate-500' : '') }}">
                        <div class="truncate">{{ $day['label'] }}</div>
                        @foreach ($holidaysByDate[$day['date']] ?? [] as $holidayName)
                            <div class="mt-1 truncate text-[11px] font-semibold text-amber-800 dark:text-amber-200" title="{{ $holidayName }}">{{ $holidayName }}</div>
                        @endforeach
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($weekHours as $hour)
                <tr class="border-t border-slate-100 dark:border-slate-800">
                    <td class="sticky left-0 z-10 bg-white px-2 py-2 font-medium dark:bg-slate-950">{{ sprintf('%02d:00', $hour) }}</td>
                    @foreach ($weekDays as $day)
                        @php
                            $cell = $weekBlocks[$day['date'].'|'.$hour] ?? ['starts' => [], 'continues' => false];
                        @endphp
                        <td
                            class="min-h-[44px] px-1 py-1 align-top {{ $cell['continues'] ? 'bg-emerald-50/80 dark:bg-emerald-950/30' : '' }} {{ $canCreate && empty($cell['starts']) ? 'cursor-pointer hover:bg-primary-50/60 dark:hover:bg-primary-950/30' : '' }}"
                            @if ($canCreate && empty($cell['starts']))
                                wire:click="openQuickCreate('{{ $day['date'] }}')"
                                title="{{ __('Novo evento neste dia') }}"
                            @endif
                        >
                            @foreach ($cell['starts'] as $block)
                                @php
                                    $past = ! empty($block['past']);
                                    $tone = match (true) {
                                        $past => 'bg-slate-100 font-medium text-slate-500 dark:bg-slate-900 dark:text-slate-400',
                                        $block['status'] === 'Pendente' => 'bg-amber-100 font-semibold text-amber-950 dark:bg-amber-950 dark:text-amber-100',
                                        $block['status'] === 'Rascunho' => 'bg-slate-200 font-semibold text-slate-800 dark:bg-slate-800 dark:text-slate-100',
                                        default => 'bg-emerald-100 font-semibold text-emerald-950 dark:bg-emerald-950 dark:text-emerald-100',
                                    };
                                @endphp
                                @if (! empty($canUpdate[$block['editId']]))
                                    <button type="button" wire:click.stop="openQuickEdit({{ (int) $block['eventId'] }})" class="mb-1 block w-full truncate rounded-lg px-1 py-1 text-left {{ $tone }}" @if ($past) title="Já passou" @endif>{{ $block['time'] }} {{ $block['title'] }}@if ($block['status']) · {{ $block['status'] }} @endif @if (! empty($block['rescheduled'])) · Remarcada @endif @if ($past)<span class="sr-only"> · Já passou</span>@endif</button>
                                @else
                                    <div class="mb-1 truncate rounded-lg px-1 py-1 {{ $tone }}" @if ($past) title="Já passou" @endif>{{ $block['time'] }} {{ $block['title'] }}@if ($block['status']) · {{ $block['status'] }} @endif @if (! empty($block['rescheduled'])) · Remarcada @endif @if ($past)<span class="sr-only"> · Já passou</span>@endif</div>
                                @endif
                            @endforeach
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
