<?php

namespace App\Services\Agenda;

use App\Models\Event;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Vista anual: quadro Kanban (Trello) por mês + mural de densidade (CAL-YEAR).
 */
class AgendaYearLayout
{
    /**
     * Quadro estilo Trello: uma coluna por mês civil, cartões = ocorrências.
     *
     * @return list<array{
     *   month:int,
     *   name:string,
     *   label:string,
     *   cursor:string,
     *   isCurrent:bool,
     *   cards:list<array{
     *     eventId:int,
     *     editId:int,
     *     date:string,
     *     day:int,
     *     time:string,
     *     title:string,
     *     type:string,
     *     place:string,
     *     status:?string,
     *     statusTone:string
     *   }>
     * }>
     */
    public function board(AgendaReadResult $result): array
    {
        $start = $result->rangeStart?->copy()->timezone(config('app.timezone'));
        $end = $result->rangeEnd?->copy()->timezone(config('app.timezone'));
        if ($start === null || $end === null) {
            return [];
        }

        $tz = config('app.timezone');
        $today = now($tz);
        /** @var array<string, list<array<string,mixed>>> $byMonth */
        $byMonth = [];

        foreach ($result->entries() as $event) {
            $eventStart = $event->starts_at->copy()->timezone($tz);
            if ($eventStart->lt($start) || $eventStart->gte($end)) {
                continue;
            }

            $key = $eventStart->format('Y-m');
            $status = $event->effectiveStatus();
            $byMonth[$key][] = [
                'eventId' => (int) $event->id,
                'editId' => $event->agendaEditId(),
                'date' => $eventStart->toDateString(),
                'day' => (int) $eventStart->day,
                'time' => $eventStart->format('H:i'),
                'title' => AgendaDisplayTitle::from((string) $event->title),
                'type' => $event->eventType?->name ?? '—',
                'place' => $event->meetingRoom?->name ?? $event->location?->name ?? '—',
                'status' => match ($status) {
                    'pending_approval' => 'Pendente',
                    'draft' => 'Rascunho',
                    default => null,
                },
                'statusTone' => match ($status) {
                    'pending_approval' => 'warning',
                    'draft' => 'neutral',
                    default => 'success',
                },
                'past' => $event->hasEnded(),
            ];
        }

        $columns = [];
        $cursor = $start->copy()->startOfMonth();
        while ($cursor->lt($end)) {
            $key = $cursor->format('Y-m');
            $month = (int) $cursor->month;
            $cards = $byMonth[$key] ?? [];
            usort($cards, fn (array $a, array $b) => [$a['date'], $a['time'], $a['eventId']] <=> [$b['date'], $b['time'], $b['eventId']]);

            $columns[] = [
                'month' => $month,
                'name' => $cursor->copy()->locale(app()->getLocale())->translatedFormat('F'),
                'label' => $cursor->copy()->locale(app()->getLocale())->translatedFormat('M'),
                'cursor' => $cursor->toDateString(),
                'isCurrent' => $today->year === (int) $cursor->year && $today->month === $month,
                'cards' => $cards,
            ];
            $cursor->addMonth();
        }

        return $columns;
    }

    /**
     * Gantt de conflitos: qualquer par com horário sobreposto (sala independente).
     *
     * @return array{
     *   conflictCount:int,
     *   cards:list<array{
     *     place:string,
     *     when:string,
     *     date:string,
     *     leftTitle:string,
     *     rightTitle:string,
     *     leftPlace:string,
     *     rightPlace:string,
     *     leftEditId:int,
     *     rightEditId:int,
     *     leftTime:string,
     *     rightTime:string
     *   }>,
     *   months:list<array{month:int,label:string,name:string,cursor:string,left:float,width:float}>,
     *   todayPct:?float,
     *   lanes:list<array{
     *     label:string,
     *     conflictCount:int,
     *     bars:list<array{eventId:int,editId:int,left:float,width:float,date:string,time:string,title:string,conflicts:bool}>
     *   }>
     * }
     */
    public function gantt(AgendaReadResult $result): array
    {
        $empty = [
            'conflictCount' => 0,
            'cards' => [],
            'months' => [],
            'todayPct' => null,
            'lanes' => [],
        ];

        $start = $result->rangeStart?->copy()->timezone(config('app.timezone'));
        $end = $result->rangeEnd?->copy()->timezone(config('app.timezone'));
        if ($start === null || $end === null) {
            return $empty;
        }

        $tz = config('app.timezone');
        $daysInYear = max(1, $start->diffInDays($end));
        $scale = $this->periodScale($start, $end, $daysInYear);

        /** @var list<array{event:Event,start:Carbon,end:Carbon,place:string,placeKey:?string}> $items */
        $items = [];
        foreach ($result->entries() as $event) {
            $eventStart = $event->starts_at->copy()->timezone($tz);
            $eventEnd = ($event->ends_at ?? $event->starts_at)->copy()->timezone($tz);
            if ($eventEnd->lte($start) || $eventStart->gte($end)) {
                continue;
            }

            $placeKey = $event->meeting_room_id
                ? 'room:'.(int) $event->meeting_room_id
                : ($event->location_id ? 'loc:'.(int) $event->location_id : null);

            $items[] = [
                'event' => $event,
                'start' => $eventStart,
                'end' => $eventEnd,
                'placeKey' => $placeKey,
                'place' => $event->meetingRoom?->name
                    ?? $event->location?->name
                    ?? 'Sem local',
            ];
        }

        usort($items, fn (array $a, array $b) => $a['start'] <=> $b['start']);
        $n = count($items);
        $cardsByPair = [];
        /** @var array<string, array{count:int, ids:array<int,true>}> $byDay */
        $byDay = [];

        for ($i = 0; $i < $n; $i++) {
            if ($items[$i]['placeKey'] === null) {
                continue;
            }
            for ($j = $i + 1; $j < $n; $j++) {
                if ($items[$j]['start']->gte($items[$i]['end'])) {
                    break;
                }
                if ($items[$j]['placeKey'] !== $items[$i]['placeKey']) {
                    continue;
                }
                if (! ($items[$i]['start']->lt($items[$j]['end']) && $items[$i]['end']->gt($items[$j]['start']))) {
                    continue;
                }

                $left = $items[$i];
                $right = $items[$j];
                $leftId = (int) $left['event']->id;
                $rightId = (int) $right['event']->id;
                $pairKey = $leftId < $rightId ? $leftId.'-'.$rightId : $rightId.'-'.$leftId;
                $dateKey = $left['start']->toDateString();
                $byDay[$dateKey]['count'] = ($byDay[$dateKey]['count'] ?? 0) + 1;
                $byDay[$dateKey]['ids'][$leftId] = true;
                $byDay[$dateKey]['ids'][$rightId] = true;

                $cardsByPair[$pairKey] = [
                    'place' => $left['place'],
                    'when' => $left['start']->format('d/m/Y').' · '.$left['start']->format('H:i').'–'.$left['end']->format('H:i')
                        .' × '.$right['start']->format('H:i').'–'.$right['end']->format('H:i'),
                    'date' => $dateKey,
                    'leftTitle' => AgendaDisplayTitle::from((string) $left['event']->title),
                    'rightTitle' => AgendaDisplayTitle::from((string) $right['event']->title),
                    'leftPlace' => $left['place'],
                    'rightPlace' => $right['place'],
                    'leftEditId' => $left['event']->agendaEditId(),
                    'rightEditId' => $right['event']->agendaEditId(),
                    'leftTime' => $left['start']->format('H:i'),
                    'rightTime' => $right['start']->format('H:i'),
                    'past' => $left['event']->hasEnded() && $right['event']->hasEnded(),
                ];
            }
        }

        $cards = array_values($cardsByPair);
        usort($cards, fn (array $a, array $b) => [$a['date'], $a['leftTime'], $a['leftTitle']] <=> [$b['date'], $b['leftTime'], $b['leftTitle']]);

        $itemsById = [];
        foreach ($items as $item) {
            $itemsById[(int) $item['event']->id] = $item;
        }

        $lanes = [];
        ksort($byDay);
        foreach ($byDay as $dateKey => $meta) {
            $bars = [];
            foreach (array_keys($meta['ids']) as $eventId) {
                $item = $itemsById[$eventId] ?? null;
                if ($item === null) {
                    continue;
                }
                $pos = $this->barPosition($start, $end, $daysInYear, $item['start'], $item['end'], 0.45);
                $bars[] = [
                    'eventId' => $eventId,
                    'editId' => $item['event']->agendaEditId(),
                    'left' => $pos['left'],
                    'width' => $pos['width'],
                    'date' => $item['start']->toDateString(),
                    'time' => $item['start']->format('H:i'),
                    'title' => AgendaDisplayTitle::from((string) $item['event']->title),
                    'conflicts' => true,
                    'past' => $item['event']->hasEnded(),
                ];
            }
            usort($bars, fn (array $a, array $b) => [$a['date'], $a['time'], $a['eventId']] <=> [$b['date'], $b['time'], $b['eventId']]);

            $dayLabel = Carbon::parse($dateKey, $tz)->locale(app()->getLocale())->translatedFormat('d M');
            $lanes[] = [
                'label' => $dayLabel,
                'conflictCount' => (int) $meta['count'],
                'bars' => $bars,
            ];
        }

        return [
            'conflictCount' => count($cards),
            'cards' => $cards,
            'months' => $scale['months'],
            'todayPct' => $scale['todayPct'],
            'lanes' => $lanes,
        ];
    }

    /**
     * Cronograma (timeline): cartões no eixo do ano, uma linha por série.
     *
     * @return array{
     *   months:list<array{month:int,label:string,name:string,cursor:string,left:float,width:float}>,
     *   todayPct:?float,
     *   rows:list<array{
     *     editId:int,
     *     title:string,
     *     cards:list<array{eventId:int,editId:int,left:float,width:float,date:string,day:int,time:string,title:string,status:?string}>
     *   }>
     * }
     */
    public function cronograma(AgendaReadResult $result): array
    {
        $start = $result->rangeStart?->copy()->timezone(config('app.timezone'));
        $end = $result->rangeEnd?->copy()->timezone(config('app.timezone'));
        if ($start === null || $end === null) {
            return ['months' => [], 'todayPct' => null, 'rows' => []];
        }

        $tz = config('app.timezone');
        $daysInYear = max(1, $start->diffInDays($end));
        $scale = $this->periodScale($start, $end, $daysInYear);

        /** @var array<int, array{editId:int,title:string,cards:list<array<string,mixed>>}> $rows */
        $rows = [];
        foreach ($result->entries() as $event) {
            $eventStart = $event->starts_at->copy()->timezone($tz);
            $eventEnd = ($event->ends_at ?? $event->starts_at)->copy()->timezone($tz);
            if ($eventEnd->lte($start) || $eventStart->gte($end)) {
                continue;
            }

            $pos = $this->barPosition($start, $end, $daysInYear, $eventStart, $eventEnd, 0.55);
            $status = $event->effectiveStatus();
            $editId = $event->agendaEditId();
            if (! isset($rows[$editId])) {
                $rows[$editId] = [
                    'editId' => $editId,
                    'title' => AgendaDisplayTitle::from((string) $event->title),
                    'cards' => [],
                ];
            }

            $rows[$editId]['cards'][] = [
                'eventId' => (int) $event->id,
                'editId' => $editId,
                'left' => $pos['left'],
                'width' => $pos['width'],
                'date' => $eventStart->toDateString(),
                'day' => (int) $eventStart->day,
                'time' => $eventStart->format('H:i'),
                'title' => AgendaDisplayTitle::from((string) $event->title),
                'status' => match ($status) {
                    'pending_approval' => 'Pendente',
                    'draft' => 'Rascunho',
                    default => null,
                },
                'past' => $event->hasEnded(),
            ];
        }

        $ordered = array_values($rows);
        usort($ordered, function (array $a, array $b) {
            $aFirst = $a['cards'][0]['date'] ?? '9999-99-99';
            $bFirst = $b['cards'][0]['date'] ?? '9999-99-99';

            return [$aFirst, $a['title'], $a['editId']] <=> [$bFirst, $b['title'], $b['editId']];
        });

        return [
            'months' => $scale['months'],
            'todayPct' => $scale['todayPct'],
            'rows' => $ordered,
        ];
    }

    /**
     * Tabela anual (estilo planilha): uma linha por ocorrência.
     *
     * @return list<array{
     *   eventId:int,
     *   editId:int,
     *   date:string,
     *   dateLabel:string,
     *   time:string,
     *   title:string,
     *   type:string,
     *   place:string,
     *   status:?string,
     *   statusTone:string
     * }>
     */
    public function table(AgendaReadResult $result): array
    {
        $start = $result->rangeStart?->copy()->timezone(config('app.timezone'));
        $end = $result->rangeEnd?->copy()->timezone(config('app.timezone'));
        if ($start === null || $end === null) {
            return [];
        }

        $tz = config('app.timezone');
        $rows = [];
        foreach ($result->entries() as $event) {
            $eventStart = $event->starts_at->copy()->timezone($tz);
            if ($eventStart->lt($start) || $eventStart->gte($end)) {
                continue;
            }

            $status = $event->effectiveStatus();
            $rows[] = [
                'eventId' => (int) $event->id,
                'editId' => $event->agendaEditId(),
                'date' => $eventStart->toDateString(),
                'dateLabel' => $eventStart->copy()->locale(app()->getLocale())->translatedFormat('d/m/Y (D)'),
                'time' => $eventStart->format('H:i'),
                'title' => AgendaDisplayTitle::from((string) $event->title),
                'type' => $event->eventType?->name ?? '—',
                'place' => $event->meetingRoom?->name ?? $event->location?->name ?? '—',
                'status' => match ($status) {
                    'pending_approval' => 'Pendente',
                    'draft' => 'Rascunho',
                    'published' => 'Publicado',
                    default => null,
                },
                'statusTone' => match ($status) {
                    'pending_approval' => 'warning',
                    'draft' => 'neutral',
                    'published' => 'success',
                    default => 'neutral',
                },
            ];
        }

        usort($rows, fn (array $a, array $b) => [$a['date'], $a['time'], $a['eventId']] <=> [$b['date'], $b['time'], $b['eventId']]);

        return $rows;
    }

    /**
     * Planejamento: Gantt gráfico (barras coloridas por estado) para o ano.
     *
     * @return array{
     *   months:list<array{month:int,label:string,name:string,cursor:string,left:float,width:float}>,
     *   todayPct:?float,
     *   rows:list<array{
     *     editId:int,
     *     title:string,
     *     type:string,
     *     bars:list<array{eventId:int,editId:int,left:float,width:float,date:string,time:string,title:string,tone:string,status:?string}>
     *   }>
     * }
     */
    public function planejamento(AgendaReadResult $result): array
    {
        $start = $result->rangeStart?->copy()->timezone(config('app.timezone'));
        $end = $result->rangeEnd?->copy()->timezone(config('app.timezone'));
        if ($start === null || $end === null) {
            return ['months' => [], 'todayPct' => null, 'rows' => []];
        }

        $tz = config('app.timezone');
        $daysInYear = max(1, $start->diffInDays($end));
        $scale = $this->periodScale($start, $end, $daysInYear);

        /** @var array<int, array{editId:int,title:string,type:string,bars:list<array<string,mixed>>}> $rows */
        $rows = [];
        foreach ($result->entries() as $event) {
            $eventStart = $event->starts_at->copy()->timezone($tz);
            $eventEnd = ($event->ends_at ?? $event->starts_at)->copy()->timezone($tz);
            if ($eventEnd->lte($start) || $eventStart->gte($end)) {
                continue;
            }

            $pos = $this->barPosition($start, $end, $daysInYear, $eventStart, $eventEnd, 0.4);
            $status = $event->effectiveStatus();
            $editId = $event->agendaEditId();
            if (! isset($rows[$editId])) {
                $rows[$editId] = [
                    'editId' => $editId,
                    'title' => AgendaDisplayTitle::from((string) $event->title),
                    'type' => $event->eventType?->name ?? '—',
                    'bars' => [],
                ];
            }

            $rows[$editId]['bars'][] = [
                'eventId' => (int) $event->id,
                'editId' => $editId,
                'left' => $pos['left'],
                'width' => $pos['width'],
                'date' => $eventStart->toDateString(),
                'time' => $eventStart->format('H:i'),
                'title' => AgendaDisplayTitle::from((string) $event->title),
                'status' => match ($status) {
                    'pending_approval' => 'Pendente',
                    'draft' => 'Rascunho',
                    default => null,
                },
                'tone' => match (true) {
                    $event->hasEnded() => 'bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                    $status === 'pending_approval' => 'bg-amber-500 text-white',
                    $status === 'draft' => 'bg-slate-400 text-white',
                    default => 'bg-primary-600 text-white',
                },
                'past' => $event->hasEnded(),
            ];
        }

        $ordered = array_values($rows);
        usort($ordered, function (array $a, array $b) {
            $aFirst = $a['bars'][0]['date'] ?? '9999-99-99';
            $bFirst = $b['bars'][0]['date'] ?? '9999-99-99';

            return [$aFirst, $a['title'], $a['editId']] <=> [$bFirst, $b['title'], $b['editId']];
        });

        return [
            'months' => $scale['months'],
            'todayPct' => $scale['todayPct'],
            'rows' => $ordered,
        ];
    }

    /**
     * @return list<array{
     *   month:int,
     *   name:string,
     *   label:string,
     *   cursor:string,
     *   eventCount:int,
     *   busyDays:int,
     *   weeks:list<list<array{date:string,inMonth:bool,isToday:bool,day:int,count:int,hasPending:bool,hasDraft:bool,titles:list<string>}>>
     * }>
     */
    public function mural(AgendaReadResult $result): array
    {
        $start = $result->rangeStart?->copy()->timezone(config('app.timezone'))->startOfYear();
        $end = $result->rangeEnd?->copy()->timezone(config('app.timezone'));
        if ($start === null || $end === null) {
            return [];
        }

        $byDay = $this->countsByDay($result, $start, $end);
        $months = [];

        for ($month = 1; $month <= 12; $month++) {
            $monthStart = $start->copy()->month($month)->startOfMonth();
            $weeks = $this->monthWeeks($monthStart, $byDay);
            $eventCount = 0;
            $busyDays = 0;
            foreach ($weeks as $week) {
                foreach ($week as $day) {
                    if (! $day['inMonth'] || $day['count'] < 1) {
                        continue;
                    }
                    $eventCount += (int) $day['count'];
                    $busyDays++;
                }
            }
            $months[] = [
                'month' => $month,
                'name' => $monthStart->copy()->locale(app()->getLocale())->translatedFormat('F'),
                'label' => $monthStart->copy()->locale(app()->getLocale())->translatedFormat('M'),
                'cursor' => $monthStart->toDateString(),
                'eventCount' => $eventCount,
                'busyDays' => $busyDays,
                'weeks' => $weeks,
            ];
        }

        return $months;
    }

    /**
     * Escala de meses no intervalo (mês ou ano).
     *
     * @return array{months:list<array{month:int,label:string,name:string,cursor:string,left:float,width:float}>,todayPct:?float}
     */
    protected function periodScale(CarbonInterface $start, CarbonInterface $end, int $daysInPeriod): array
    {
        $tz = config('app.timezone');
        $months = [];
        $cursor = $start->copy()->startOfMonth();
        while ($cursor->lt($end)) {
            $segStart = $cursor->copy()->lt($start) ? $start->copy() : $cursor->copy();
            $segEnd = $cursor->copy()->addMonth();
            if ($segEnd->gt($end)) {
                $segEnd = $end->copy();
            }
            $leftDays = $start->diffInDays($segStart);
            $widthDays = max(1, $segStart->diffInDays($segEnd));
            $months[] = [
                'month' => (int) $cursor->month,
                'label' => $cursor->copy()->locale(app()->getLocale())->translatedFormat('M'),
                'name' => $cursor->copy()->locale(app()->getLocale())->translatedFormat('F'),
                'cursor' => $segStart->toDateString(),
                'left' => round(($leftDays / $daysInPeriod) * 100, 4),
                'width' => round(($widthDays / $daysInPeriod) * 100, 4),
            ];
            $cursor->addMonth();
        }

        $today = now($tz)->startOfDay();
        $todayPct = null;
        if ($today->gte($start) && $today->lt($end)) {
            $todayPct = round(($start->diffInDays($today) / $daysInPeriod) * 100, 4);
        }

        return ['months' => $months, 'todayPct' => $todayPct];
    }

    /**
     * @return array{left:float,width:float}
     */
    protected function barPosition(
        CarbonInterface $rangeStart,
        CarbonInterface $rangeEnd,
        int $daysInYear,
        CarbonInterface $eventStart,
        CarbonInterface $eventEnd,
        float $minWidth,
    ): array {
        $clippedStart = $eventStart->lt($rangeStart) ? $rangeStart->copy() : $eventStart->copy();
        $clippedEnd = $eventEnd->gt($rangeEnd) ? $rangeEnd->copy() : $eventEnd->copy();
        $leftDays = $rangeStart->diffInDays($clippedStart->copy()->startOfDay());
        $spanDays = max(1, $clippedStart->copy()->startOfDay()->diffInDays($clippedEnd->copy()->startOfDay()->addDay()));
        $left = ($leftDays / $daysInYear) * 100;
        $width = max($minWidth, ($spanDays / $daysInYear) * 100);
        if ($left + $width > 100) {
            $width = max($minWidth, 100 - $left);
        }

        return [
            'left' => round($left, 4),
            'width' => round($width, 4),
        ];
    }

    public function yearLabel(AgendaReadResult $result): string
    {
        $start = $result->rangeStart?->copy()->timezone(config('app.timezone'));

        return $start ? (string) $start->year : '';
    }

    /**
     * @param  array<string, array{count:int,hasPending:bool,hasDraft:bool,titles:list<string>}>  $byDay
     * @return list<list<array{date:string,inMonth:bool,isToday:bool,day:int,count:int,hasPending:bool,hasDraft:bool,titles:list<string>}>>
     */
    protected function monthWeeks(CarbonInterface $monthStart, array $byDay): array
    {
        $month = (int) $monthStart->month;
        $year = (int) $monthStart->year;
        $cursor = $monthStart->copy()->startOfWeek(CarbonInterface::MONDAY);
        $gridEnd = $monthStart->copy()->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY)->addDay()->startOfDay();
        $weeks = [];
        $week = [];
        $today = now(config('app.timezone'))->toDateString();

        while ($cursor->lt($gridEnd)) {
            $key = $cursor->toDateString();
            $meta = $byDay[$key] ?? ['count' => 0, 'hasPending' => false, 'hasDraft' => false, 'titles' => []];
            $week[] = [
                'date' => $key,
                'inMonth' => $cursor->month === $month && $cursor->year === $year,
                'isToday' => $key === $today,
                'isPast' => $key < $today,
                'day' => $cursor->day,
                'count' => (int) $meta['count'],
                'hasPending' => (bool) $meta['hasPending'],
                'hasDraft' => (bool) $meta['hasDraft'],
                'titles' => array_values($meta['titles'] ?? []),
            ];
            $cursor->addDay();
            if (count($week) === 7) {
                $weeks[] = $week;
                $week = [];
            }
        }

        return $weeks;
    }

    /**
     * @return array<string, array{count:int,hasPending:bool,hasDraft:bool,titles:list<string>}>
     */
    protected function countsByDay(AgendaReadResult $result, CarbonInterface $start, CarbonInterface $end): array
    {
        $byDay = [];
        foreach ($result->entries() as $event) {
            $title = AgendaDisplayTitle::from((string) $event->title);
            foreach ($this->overlappingDays($event, $start, $end) as $day) {
                $key = $day->toDateString();
                if (! isset($byDay[$key])) {
                    $byDay[$key] = ['count' => 0, 'hasPending' => false, 'hasDraft' => false, 'titles' => []];
                }
                $byDay[$key]['count']++;
                if (count($byDay[$key]['titles']) < 4) {
                    $byDay[$key]['titles'][] = $title;
                }
                $status = $event->effectiveStatus();
                if ($status === 'pending_approval') {
                    $byDay[$key]['hasPending'] = true;
                }
                if ($status === 'draft') {
                    $byDay[$key]['hasDraft'] = true;
                }
            }
        }

        return $byDay;
    }

    /**
     * @return list<Carbon>
     */
    protected function overlappingDays(Event $event, CarbonInterface $rangeStart, CarbonInterface $rangeEnd): array
    {
        $tz = config('app.timezone');
        $eventStart = $event->starts_at->copy()->timezone($tz);
        $eventEnd = ($event->ends_at ?? $event->starts_at)->copy()->timezone($tz);
        $cursor = $rangeStart->copy()->timezone($tz)->startOfDay();
        $days = [];

        while ($cursor->lt($rangeEnd)) {
            $dayEnd = $cursor->copy()->addDay();
            if ($eventStart->lt($dayEnd) && $eventEnd->gt($cursor)) {
                $days[] = $cursor->copy();
            }
            $cursor = $dayEnd;
        }

        return $days;
    }
}
