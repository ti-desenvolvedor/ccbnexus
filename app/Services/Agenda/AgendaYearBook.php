<?php

namespace App\Services\Agenda;

use App\Models\Event;
use App\Models\EventType;
use App\Models\User;
use Carbon\Carbon;

/**
 * Caderno anual da agenda: capa, índice, listagem geral por séries,
 * uma folha por mês, anotações e capa final.
 * A paginação é calculada aqui para o índice citar a página certa.
 */
class AgendaYearBook
{
    /**
     * O padrão do DomPDF (1.1) deixa cada linha ~4pt mais alta que no navegador;
     * com 0.8 o PDF e a prévia em tela ocupam a mesma altura.
     */
    public const PDF_FONT_HEIGHT_RATIO = 0.8;

    /**
     * Alturas em mm medidas no DomPDF (A4, folha inteira, margens internas 14/16 mm, DejaVu, PDF_FONT_HEIGHT_RATIO).
     * A paginação soma a altura estimada de cada linha; SAFETY cobre a quebra de texto estimada.
     */
    protected const MONTH_ROWS_MM = 233.8;

    protected const LISTING_FIRST_ROWS_MM = 222.9;

    protected const LISTING_ROWS_MM = 227.4;

    protected const SAFETY_MM = 3.0;

    protected const CAL_HEAD_MM = 7.8;

    protected const CAL_WEEK_MM = 9.2;

    protected const LEGEND_BASE_MM = 6.0;

    protected const LEGEND_ROW_MM = 4.8;

    protected const DAY_MM = 7.4;

    protected const ENTRY_BASE_MM = 2.3;

    protected const ENTRY_TITLE_LINE_MM = 3.95;

    protected const ENTRY_WHERE_LINE_MM = 3.4;

    protected const ENTRY_TITLE_CHARS = 64;

    protected const ENTRY_WHERE_CHARS = 82;

    protected const LISTING_BAND_MM = 8.4;

    protected const LISTING_BASE_MM = 3.75;

    protected const LISTING_TITLE_CHARS = 50;

    protected const LISTING_META_LINE_MM = 3.5;

    protected const LISTING_META_CHARS = 68;

    protected const LISTING_MONTHS_CHARS = 27;

    /** Espaço da etiqueta «Regional» ao lado do título, em caracteres do título. */
    protected const REGIONAL_TAG_CHARS = 9;

    /** @var array<int, string> */
    public const MONTHS = [
        1 => 'Janeiro',
        2 => 'Fevereiro',
        3 => 'Março',
        4 => 'Abril',
        5 => 'Maio',
        6 => 'Junho',
        7 => 'Julho',
        8 => 'Agosto',
        9 => 'Setembro',
        10 => 'Outubro',
        11 => 'Novembro',
        12 => 'Dezembro',
    ];

    /** Altura da etiqueta «Regional» entra na paginação só quando o caderno a mostra. */
    protected bool $markRegional = false;

    public function __construct(
        protected AgendaReadQuery $query,
        protected AgendaMonthLayout $layout,
        protected AgendaSeriesSummary $series,
        protected AgendaHolidayMarkers $holidays,
    ) {}

    /**
     * @return array{
     *     year: int,
     *     regionalName: string,
     *     includesDrafts: bool,
     *     truncated: bool,
     *     filterNote: string,
     *     eventCount: int,
     *     pages: list<array<string, mixed>>
     * }
     */
    public function compose(
        User $user,
        int $year,
        string $search = '',
        ?int $eventTypeId = null,
        string $channel = '',
        string $status = '',
        string $scope = '',
        ?int $administrationId = null,
        array $excludedEventIds = [],
        bool $markRegional = false,
    ): array {
        $this->markRegional = $markRegional;
        $months = [];
        $seen = [];
        $summary = [];
        $includesDrafts = false;
        $truncated = false;
        $regionalName = '';
        $holidayDates = [];
        $holidayYearLoaded = false;

        foreach (self::MONTHS as $number => $name) {
            $result = $this->query->read($user, AgendaReadCriteria::pdf(
                cursor: sprintf('%04d-%02d-01', $year, $number),
                search: $search,
                eventTypeId: $eventTypeId,
                channel: $channel,
                status: $status,
                scope: $scope,
                administrationId: $administrationId,
                excludedEventIds: $excludedEventIds,
            ));
            $includesDrafts = $includesDrafts || $result->includesDrafts;
            $truncated = $truncated || $result->truncated;
            $regionalName = $regionalName !== '' ? $regionalName : (string) ($result->entries()->first()?->regional?->name ?? '');

            if (! $holidayYearLoaded) {
                $holidayDates = $this->holidays->datesForYear($year, $result->regionalId);
                $holidayYearLoaded = true;
            }

            $days = $this->layout->agenda($result, withEndTime: false);
            $count = $result->entries()->count();
            $months[$number] = [
                'name' => $name,
                'count' => $count,
                'calendar' => $this->calendar($year, $number, $result, $holidayDates),
                'rows' => $this->monthRows($days),
            ];

            foreach ($result->entries() as $event) {
                if (isset($seen[$event->id])) {
                    continue;
                }
                $seen[$event->id] = true;
                $startMonth = (int) $event->starts_at->copy()->timezone(config('app.timezone'))->month;
                $this->rememberSummary($summary, $event, $startMonth);
            }
        }

        $listingRows = $this->summaryRows($summary);

        $page = self::MONTH_ROWS_MM - self::SAFETY_MM;
        $listingPages = $this->paginate(
            $listingRows,
            self::LISTING_FIRST_ROWS_MM - self::SAFETY_MM,
            self::LISTING_ROWS_MM - self::SAFETY_MM - self::LISTING_BAND_MM,
            fn (array $row): float => $this->listingRowHeight($row),
        );
        $monthPageGroups = [];
        foreach ($months as $number => $month) {
            $monthPageGroups[$number] = $month['rows'] === []
                ? [[]]
                : $this->paginate(
                    $month['rows'],
                    $page - $this->calendarHeight($month['calendar']),
                    $page,
                    fn (array $row): float => $this->monthRowHeight($row),
                );
        }

        $listingStart = 3;
        $cursor = $listingStart + count($listingPages);
        $monthStarts = [];
        foreach ($monthPageGroups as $number => $group) {
            $monthStarts[$number] = $cursor;
            $cursor += count($group);
        }

        $notesNumber = $cursor;
        $endNumber = $cursor + 1;

        $index = [[
            'label' => 'Listagem geral',
            'page' => $listingStart,
            'detail' => $this->countLabel($this->summaryEventCount($summary)),
        ]];
        foreach (self::MONTHS as $number => $name) {
            $index[] = [
                'label' => $name,
                'page' => $monthStarts[$number],
                'detail' => $this->countLabel($months[$number]['count']),
            ];
        }
        $index[] = [
            'label' => 'Anotações',
            'page' => $notesNumber,
            'detail' => 'linhas para escrever',
        ];

        $pages = [
            ['kind' => 'cover', 'number' => 1],
            ['kind' => 'index', 'number' => 2, 'entries' => $index],
        ];

        $openBand = null;
        foreach ($listingPages as $offset => $rows) {
            if ($rows !== [] && ($rows[0]['kind'] ?? '') !== 'band' && $openBand !== null) {
                array_unshift($rows, $openBand);
            }
            foreach ($rows as $row) {
                if (($row['kind'] ?? '') === 'band') {
                    $openBand = $row;
                }
            }
            $pages[] = [
                'kind' => 'listing',
                'number' => $listingStart + $offset,
                'continued' => $offset > 0,
                'rows' => $rows,
            ];
        }

        foreach (self::MONTHS as $number => $name) {
            foreach ($monthPageGroups[$number] as $offset => $rows) {
                $pages[] = [
                    'kind' => 'month',
                    'number' => $monthStarts[$number] + $offset,
                    'name' => $name,
                    'continued' => $offset > 0,
                    'empty' => $months[$number]['rows'] === [],
                    'calendar' => $offset === 0 ? $months[$number]['calendar'] : [],
                    'hasHoliday' => $offset === 0 && $this->calendarHasHoliday($months[$number]['calendar']),
                    'hasBusy' => $offset === 0 && $this->calendarHasBusy($months[$number]['calendar']),
                    'rows' => $rows,
                ];
            }
        }

        $pages[] = ['kind' => 'notes', 'number' => $notesNumber];
        $pages[] = ['kind' => 'end-cover', 'number' => $endNumber];

        return [
            'year' => $year,
            'regionalName' => $regionalName,
            'includesDrafts' => $includesDrafts,
            'truncated' => $truncated,
            'filterNote' => $this->filterNote($search, $eventTypeId, $channel, $status),
            'eventCount' => count($seen),
            'markRegional' => $markRegional,
            'pages' => $pages,
        ];
    }

    /**
     * Eventos do ano que entrariam no caderno, um por série, para a secretaria escolher quais tirar.
     *
     * @return list<array{id: int, title: string, regional: bool, count: int, first: string, recurring: bool}>
     */
    public function candidates(
        User $user,
        int $year,
        ?int $eventTypeId = null,
        string $channel = '',
        string $status = '',
        string $scope = '',
        ?int $administrationId = null,
    ): array {
        $tz = config('app.timezone');
        $items = [];
        foreach (array_keys(self::MONTHS) as $number) {
            $result = $this->query->read($user, AgendaReadCriteria::pdf(
                cursor: sprintf('%04d-%02d-01', $year, $number),
                eventTypeId: $eventTypeId,
                channel: $channel,
                status: $status,
                scope: $scope,
                administrationId: $administrationId,
            ));
            foreach ($result->entries() as $event) {
                $root = (int) ($event->parent_event_id ?: $event->id);
                $start = $event->starts_at->copy()->timezone($tz);
                if (! isset($items[$root])) {
                    $items[$root] = [
                        'id' => $root,
                        'title' => AgendaDisplayTitle::from((string) $event->title),
                        'regional' => $event->administration_id === null,
                        'count' => 0,
                        'first' => $start->format('Y-m-d H:i'),
                        'recurring' => $event->parent_event_id !== null || $event->is_occurrence,
                        'dates' => [],
                    ];
                }
                $items[$root]['dates'][$event->id] = true;
                $items[$root]['count'] = count($items[$root]['dates']);
                $items[$root]['recurring'] = $items[$root]['recurring'] || $items[$root]['count'] > 1;
            }
        }

        $list = array_map(function (array $item): array {
            unset($item['dates']);

            return $item;
        }, array_values($items));
        usort($list, fn (array $a, array $b): int => [$a['first'], mb_strtolower($a['title'])] <=> [$b['first'], mb_strtolower($b['title'])]);

        return $list;
    }

    /**
     * Enche cada folha pela altura estimada das linhas. Um título de bloco (dia ou série)
     * só entra se couber junto com a linha seguinte, para não ficar sozinho no pé da folha.
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  \Closure(array<string, mixed>): float  $height
     * @return list<list<array<string, mixed>>>
     */
    protected function paginate(array $rows, float $firstBudget, float $nextBudget, \Closure $height): array
    {
        if ($rows === []) {
            return [[]];
        }

        $pages = [];
        $current = [];
        $budget = $firstBudget;
        $used = 0.0;

        foreach ($rows as $index => $row) {
            $needed = $height($row);
            if (in_array($row['kind'] ?? '', ['band', 'day'], true) && isset($rows[$index + 1])) {
                $needed += $height($rows[$index + 1]);
            }
            if ($current !== [] && $used + $needed > $budget) {
                $pages[] = $current;
                $current = [];
                $budget = $nextBudget;
                $used = 0.0;
            }
            $current[] = $row;
            $used += $height($row);
        }

        $pages[] = $current;

        return $pages;
    }

    /**
     * @param  list<list<array<string, mixed>>>  $weeks
     */
    protected function calendarHeight(array $weeks): float
    {
        $days = collect($weeks)->flatten(1)->filter(fn (array $day): bool => $day['inMonth']);
        $items = ($days->contains(fn (array $day): bool => $day['busy'] && $day['color'] === null) ? 1 : 0)
            + $days->filter(fn (array $day): bool => $day['busy'] && $day['color'] !== null)->pluck('color')->unique()->count()
            + ($days->contains(fn (array $day): bool => $day['holiday']) ? 1 : 0)
            + ($days->contains(fn (array $day): bool => $day['busy'] && $day['holiday']) ? 1 : 0);
        $legendRows = $items === 0 ? 0 : ($items > 3 ? (int) ceil($items / 2) : 1);

        return self::CAL_HEAD_MM
            + self::CAL_WEEK_MM * count($weeks)
            + ($legendRows === 0 ? 0 : self::LEGEND_BASE_MM + self::LEGEND_ROW_MM * $legendRows);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function monthRowHeight(array $row): float
    {
        if (($row['kind'] ?? '') === 'day') {
            return self::DAY_MM;
        }

        $title = (string) ($row['title'] ?? '').(! empty($row['status']) ? ' · '.$row['status'] : '')
            .$this->regionalTagSpace($row);
        $where = implode(' · ', array_filter([
            (string) ($row['type'] ?? ''),
            (string) ($row['place'] ?? ''),
            ($row['attendant'] ?? '—') !== '—' ? (string) $row['attendant'] : '',
        ], fn (string $part): bool => $part !== ''));

        return self::ENTRY_BASE_MM
            + self::ENTRY_TITLE_LINE_MM * $this->lines($title, self::ENTRY_TITLE_CHARS)
            + self::ENTRY_WHERE_LINE_MM * $this->lines($where, self::ENTRY_WHERE_CHARS);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function listingRowHeight(array $row): float
    {
        if (($row['kind'] ?? '') === 'band') {
            return self::LISTING_BAND_MM;
        }

        $meta = (string) ($row['meta'] ?? '');
        $eventColumn = self::ENTRY_TITLE_LINE_MM * $this->lines((string) ($row['title'] ?? '').$this->regionalTagSpace($row), self::LISTING_TITLE_CHARS)
            + ($meta === '' ? 0 : self::LISTING_META_LINE_MM * $this->lines($meta, self::LISTING_META_CHARS));
        $monthsColumn = self::ENTRY_TITLE_LINE_MM * $this->lines((string) ($row['months'] ?? ''), self::LISTING_MONTHS_CHARS);

        return self::LISTING_BASE_MM + max($eventColumn, $monthsColumn);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function regionalTagSpace(array $row): string
    {
        return $this->markRegional && ! empty($row['regional']) ? ' '.str_repeat('x', self::REGIONAL_TAG_CHARS - 1) : '';
    }

    protected function lines(string $text, int $chars): int
    {
        $lines = 1;
        $width = 0;
        foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $length = mb_strlen($word);
            if ($width > 0 && $width + 1 + $length > $chars) {
                $lines++;
                $width = 0;
            }
            $width += ($width > 0 ? 1 : 0) + $length;
            while ($width > $chars) {
                $lines++;
                $width -= $chars;
            }
        }

        return $lines;
    }

    /**
     * @param  list<array{heading: string, events: list<array<string, mixed>>}>  $days
     * @return list<array<string, mixed>>
     */
    protected function monthRows(array $days): array
    {
        $rows = [];
        foreach ($days as $day) {
            $rows[] = ['kind' => 'day', 'label' => $day['heading']];
            foreach ($day['events'] as $event) {
                $rows[] = ['kind' => 'event'] + $event;
            }
        }

        return $rows;
    }

    /**
     * @param  array<string, true>  $holidayDates
     * @return list<list<array{day: int, inMonth: bool, busy: bool, color: ?string, holiday: bool}>>
     */
    protected function calendar(int $year, int $month, AgendaReadResult $result, array $holidayDates): array
    {
        $tz = config('app.timezone');
        $busy = [];
        $colors = [];
        foreach ($result->entries() as $event) {
            $date = $event->starts_at->copy()->timezone($tz)->toDateString();
            $busy[$date] = true;
            $colors[$date] ??= AgendaReportColors::normalize($event->report_color);
        }

        $cursor = Carbon::create($year, $month, 1, 0, 0, 0, $tz)->startOfWeek(Carbon::MONDAY);
        $weeks = [];
        do {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                $inMonth = $cursor->month === $month && $cursor->year === $year;
                $week[] = [
                    'day' => $cursor->day,
                    'inMonth' => $inMonth,
                    'busy' => isset($busy[$cursor->toDateString()]),
                    'color' => $colors[$cursor->toDateString()] ?? null,
                    'holiday' => $inMonth && isset($holidayDates[$cursor->toDateString()]),
                ];
                $cursor->addDay();
            }
            $weeks[] = $week;
        } while ($cursor->month === $month && $cursor->year === $year);

        return $weeks;
    }

    /**
     * @param  list<list<array{holiday?: bool}>>  $weeks
     */
    protected function calendarHasHoliday(array $weeks): bool
    {
        foreach ($weeks as $week) {
            foreach ($week as $day) {
                if ($day['holiday'] ?? false) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  list<list<array{inMonth: bool, busy: bool}>>  $weeks
     */
    protected function calendarHasBusy(array $weeks): bool
    {
        foreach ($weeks as $week) {
            foreach ($week as $day) {
                if ($day['inMonth'] && $day['busy']) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<string, array{series: string, seriesTitle: string, order: int, title: string, color: ?string, regional: bool, months: array<int, true>, times: array<string, true>, places: array<string, true>}>  $summary
     */
    protected function rememberSummary(array &$summary, Event $event, int $month): void
    {
        $identity = $this->series->identity($event);
        $key = $identity['groupKey'];
        if (! isset($summary[$key])) {
            $status = match ($event->effectiveStatus()) {
                'pending_approval' => 'Pendente',
                'draft' => 'Rascunho',
                default => null,
            };
            $summary[$key] = [
                'series' => $identity['seriesKey'],
                'seriesTitle' => $identity['seriesTitle'],
                'order' => $identity['order'],
                'title' => $status ? $identity['title'].' · '.$status : $identity['title'],
                'color' => AgendaReportColors::normalize($event->report_color),
                'regional' => $event->administration_id === null,
                'months' => [],
                'times' => [],
                'places' => [],
            ];
        }

        $summary[$key]['months'][$month] = true;
        $tz = config('app.timezone');
        $summary[$key]['times'][$event->starts_at->copy()->timezone($tz)->format('H:i')] = true;
        $place = $event->meetingRoom?->name ?? $event->location?->name;
        if (is_string($place) && $place !== '') {
            $summary[$key]['places'][$place] = true;
        }
    }

    /**
     * @param  array<string, array{series: string, seriesTitle: string, order: int, title: string, color: ?string, regional: bool, months: array<int, true>, times: array<string, true>, places: array<string, true>}>  $summary
     * @return list<array<string, mixed>>
     */
    protected function summaryRows(array $summary): array
    {
        $series = [];
        foreach ($summary as $event) {
            $key = $event['series'];
            if (! isset($series[$key])) {
                $series[$key] = [
                    'title' => $event['seriesTitle'],
                    'order' => $event['order'],
                    'events' => [],
                ];
            }
            $times = array_keys($event['times']);
            sort($times);
            $places = array_keys($event['places']);
            $meta = array_values(array_filter([
                implode(' · ', $times),
                implode(' · ', $places),
            ], fn (string $part): bool => $part !== ''));

            $series[$key]['events'][] = [
                'kind' => 'event',
                'title' => $event['title'],
                'color' => $event['color'],
                'regional' => $event['regional'],
                'meta' => implode(' · ', $meta),
                'months' => $this->series->formatMonths(array_keys($event['months'])),
                'firstMonth' => $event['months'] === [] ? 99 : min(array_keys($event['months'])),
            ];
        }

        uasort($series, fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        $rows = [];
        foreach ($series as $block) {
            usort($block['events'], fn (array $a, array $b): int => [$a['firstMonth'], mb_strtolower($a['title'])] <=> [$b['firstMonth'], mb_strtolower($b['title'])]);
            $rows[] = ['kind' => 'band', 'label' => $block['title']];
            foreach ($block['events'] as $event) {
                unset($event['firstMonth']);
                $rows[] = $event;
            }
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    protected function summaryEventCount(array $summary): int
    {
        return count($summary);
    }

    protected function countLabel(int $count): string
    {
        return match ($count) {
            0 => 'nenhum compromisso',
            1 => '1 compromisso',
            default => $count.' compromissos',
        };
    }

    protected function filterNote(string $search, ?int $eventTypeId, string $channel, string $status): string
    {
        $parts = [];
        if ($search !== '') {
            $parts[] = 'pesquisa «'.$search.'»';
        }
        if ($eventTypeId) {
            $name = EventType::query()->whereKey($eventTypeId)->value('name');
            if (is_string($name) && $name !== '') {
                $parts[] = $name;
            }
        }

        $channels = [
            'bulletin' => 'Lista de batismos',
            'whatsapp' => 'WhatsApp',
            'bulletin_only' => 'Só boletim',
            'whatsapp_only' => 'Só WhatsApp',
        ];
        if (isset($channels[$channel])) {
            $parts[] = $channels[$channel];
        }

        $statuses = [
            'draft' => 'Rascunho',
            'pending_approval' => 'Pendente',
            'published' => 'Publicado',
            'cancelled' => 'Cancelado',
            'rejected' => 'Rejeitado',
        ];
        if (isset($statuses[$status])) {
            $parts[] = $statuses[$status];
        }

        return $parts === [] ? '' : 'Filtro: '.implode(' · ', $parts);
    }
}
