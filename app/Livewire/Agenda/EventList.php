<?php

namespace App\Livewire\Agenda;

use App\Exceptions\Agenda\InvalidAgendaReadCriteria;
use App\Livewire\Concerns\UsesAccountPagination;
use App\Models\Event;
use App\Models\EventType;
use App\Models\HolidaySyncLog;
use App\Models\Regional;
use App\Services\Agenda\AgendaHolidayMarkers;
use App\Services\Agenda\AgendaMonthLayout;
use App\Services\Agenda\AgendaReadCriteria;
use App\Services\Agenda\AgendaReadQuery;
use App\Services\Agenda\AgendaReadResult;
use App\Services\Agenda\AgendaWeekLayout;
use App\Services\Agenda\AgendaYearLayout;
use App\Services\Agenda\CalendarSync;
use App\Services\Agenda\RecurrenceHorizon;
use App\Services\Agenda\RegionalHolidayPlace;
use App\Services\OrganizationalContextService;
use App\Support\AgendaListReturn;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class EventList extends Component
{
    use AuthorizesRequests;
    use UsesAccountPagination;
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    #[Url(except: 'list')]
    public string $view = 'list';

    #[Url(as: 'list', except: 'occurrences')]
    public string $listMode = 'occurrences';

    /** board = Trello/Kanban; gantt = conflitos de sala (legado URL) */
    /** calendario | board | gantt | cronograma | planejamento — strip partilhada Mensal/Anual */
    #[Url(as: 'ychart', except: 'calendario')]
    public string $yearChart = 'calendario';

    /** Calendário: 7 = semana, 15 = quinzena */
    #[Url(as: 'span', except: 7)]
    public int $calSpan = 7;

    #[Url(except: '')]
    public string $cursor = '';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $typeFilter = '';

    #[Url(except: '')]
    public string $channelFilter = '';

    #[Url(except: '')]
    public string $statusFilter = '';

    #[Url(as: 'ocultar_passados', except: false)]
    public bool $hidePast = false;

    /** Página da vista Agenda (dias com eventos). */
    /** Vista Lista: início do período livre (Y-m-d). Vazio = ano inteiro do cursor. */
    #[Url(as: 'de', except: '')]
    public string $dateFrom = '';

    /** Vista Lista: fim do período livre (Y-m-d, inclusivo). */
    #[Url(as: 'ate', except: '')]
    public string $dateUntil = '';

    public string $periodError = '';

    #[Url(as: 'apage', except: 1)]
    public int $agendaPage = 1;

    public bool $periodInvalid = false;

    public const AGENDA_DAYS_PER_PAGE = 7;

    public string $holidayNotice = '';

    public bool $holidayNoticeIsWarning = false;

    public function mount(): void
    {
        $this->sanitize();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
        $this->agendaPage = 1;
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
        $this->agendaPage = 1;
    }

    public function updatingChannelFilter(): void
    {
        $this->resetPage();
        $this->agendaPage = 1;
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
        $this->agendaPage = 1;
    }

    public function updatingHidePast(): void
    {
        $this->resetPage();
        $this->agendaPage = 1;
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateUntil(): void
    {
        $this->resetPage();
    }

    public function clearPeriod(): void
    {
        $this->dateFrom = '';
        $this->dateUntil = '';
        $this->periodError = '';
        $this->resetPage();
    }

    #[On('nexus-context-updated')]
    public function refreshForContext(): void
    {
        $this->resetPage();
        $this->agendaPage = 1;
    }

    #[On('agenda-events-changed')]
    public function refreshAfterQuickEdit(): void
    {
        // Re-render list after drawer create/update.
    }

    public function openQuickCreate(string $day): void
    {
        $this->authorize('create', Event::class);
        $this->dispatch('agenda-quick-create', day: $day);
    }

    public function openQuickEdit(int $eventId): void
    {
        $event = Event::query()->findOrFail($eventId);
        $this->authorize('update', $event);
        $this->dispatch('agenda-quick-edit', eventId: $eventId);
    }

    public function setView(string $view): void
    {
        if (! in_array($view, ['week', 'list', 'month', 'agenda', 'year'], true)) {
            return;
        }

        $this->view = $view;
        if ($view !== 'list') {
            $this->dateFrom = '';
            $this->dateUntil = '';
        }
        $this->resetPage();
        if ($view === 'year' || $view === 'month') {
            $this->listMode = 'occurrences';
            if (! in_array($this->yearChart, ['calendario', 'board', 'gantt', 'cronograma', 'planejamento'], true)) {
                $this->yearChart = 'calendario';
            }
        }
        if ($view === 'agenda') {
            $this->agendaPage = 1;
        }
    }

    public function gotoAgendaPage(int $page): void
    {
        $this->agendaPage = max(1, $page);
    }

    /**
     * Modos partilhados em Mensal / Agenda / Anual.
     * Tabela foi retirada (equivalente à aba Lista).
     */
    public function setDisplayMode(string $mode): void
    {
        if ($mode === 'conflicts') {
            $mode = 'gantt';
        }
        if ($mode === 'timeline') {
            $mode = 'cronograma';
        }
        // Legado URL ychart=table → Lista
        if ($mode === 'table') {
            $this->listMode = 'occurrences';
            $this->view = 'list';
            $this->yearChart = 'calendario';

            return;
        }

        if ($mode === 'calendario') {
            if ($this->view === 'year') {
                $this->yearChart = 'calendario';
                $this->listMode = 'occurrences';

                return;
            }
            $this->listMode = 'occurrences';
            $this->view = 'month';
            $this->yearChart = 'calendario';

            return;
        }

        if ($mode === 'agenda') {
            $this->listMode = 'occurrences';
            $this->view = 'agenda';
            $this->agendaPage = 1;

            return;
        }

        if (! in_array($mode, ['board', 'gantt', 'cronograma', 'planejamento'], true)) {
            return;
        }

        $this->listMode = 'occurrences';
        // Mantém o período: Mensal continua mensal; Anual continua anual.
        if ($this->view !== 'year') {
            $this->view = 'month';
        }
        $this->yearChart = $mode;
    }

    public function setYearChart(string $chart): void
    {
        $this->setDisplayMode($chart);
    }

    public function openDay(string $cursor): void
    {
        try {
            $day = Carbon::parse($cursor, config('app.timezone'))->startOfDay();
        } catch (\Throwable) {
            return;
        }

        $this->listMode = 'occurrences';
        $this->view = 'agenda';
        $this->cursor = $day->toDateString();
        $this->agendaPage = 1;
        $this->periodInvalid = false;
    }

    public function setCalSpan(int $span): void
    {
        if (! in_array($span, [7, 15], true)) {
            return;
        }

        $this->calSpan = $span;
        $this->periodInvalid = false;
    }

    public function setListMode(string $mode): void
    {
        if (! in_array($mode, ['occurrences', 'series'], true)) {
            return;
        }

        if ($this->view === 'year' && $mode === 'series') {
            return;
        }

        $this->listMode = $mode;
        $this->resetPage();
    }

    public function previousPeriod(): void
    {
        $cursor = $this->resolvedCursor();
        $this->cursor = match ($this->view) {
            'week' => $this->calSpan === 15
                ? $cursor->copy()->startOfDay()->subDays(15)->toDateString()
                : $cursor->copy()->startOfWeek()->subWeek()->toDateString(),
            'year', 'list' => $cursor->copy()->startOfYear()->subYear()->toDateString(),
            default => $cursor->copy()->startOfMonth()->subMonth()->toDateString(),
        };
        $this->afterPeriodMove();
    }

    protected function afterPeriodMove(): void
    {
        $this->agendaPage = 1;
        $this->periodInvalid = false;
        if ($this->view === 'list') {
            $this->dateFrom = '';
            $this->dateUntil = '';
            $this->periodError = '';
            $this->resetPage();
        }
    }

    public function nextPeriod(): void
    {
        $cursor = $this->resolvedCursor();
        $this->cursor = match ($this->view) {
            'week' => $this->calSpan === 15
                ? $cursor->copy()->startOfDay()->addDays(15)->toDateString()
                : $cursor->copy()->startOfWeek()->addWeek()->toDateString(),
            'year', 'list' => $cursor->copy()->startOfYear()->addYear()->toDateString(),
            default => $cursor->copy()->startOfMonth()->addMonth()->toDateString(),
        };
        $this->afterPeriodMove();
    }

    public function goToday(): void
    {
        $this->cursor = now()->toDateString();
        $this->afterPeriodMove();
    }

    public function openMonth(string $cursor): void
    {
        try {
            $day = Carbon::parse($cursor, config('app.timezone'))->startOfMonth();
        } catch (\Throwable) {
            return;
        }

        $this->listMode = 'occurrences';
        $this->view = 'month';
        $this->cursor = $day->toDateString();
        $this->periodInvalid = false;
    }

    public function importHolidays(
        CalendarSync $sync,
        RecurrenceHorizon $horizon,
        RegionalHolidayPlace $place,
        OrganizationalContextService $context,
    ): void {
        $this->authorize('create', Event::class);

        $regionalId = $context->activeRegionalId();
        $regional = $regionalId ? Regional::query()->find($regionalId) : null;
        if ($regional === null) {
            $this->holidayNoticeIsWarning = true;
            $this->holidayNotice = 'Selecione uma regional no topo para importar os feriados da cidade.';

            return;
        }

        $where = $place->resolve($regional);
        $log = $sync->syncIfDue([(int) now()->year]);
        $roll = $horizon->extendOpenSeries($regional->id);
        $this->holidayNoticeIsWarning = $where['state'] === null;

        $years = is_array($log->years) && $log->years !== []
            ? array_values($log->years)
            : [(int) now()->year, (int) now()->year + 1];
        $yearLabel = count($years) > 1
            ? $years[0].' e '.$years[array_key_last($years)]
            : (string) $years[0];

        if (! $log->wasRecentlyCreated && $roll['series'] === 0) {
            $when = $log->ran_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '';
            $this->holidayNotice = 'Sincronização deste mês já feita em '.$when.'. O ano atual e o seguinte já estavam carregados e não serão duplicados.';

            return;
        }

        $notice = $log->wasRecentlyCreated
            ? $this->holidayNotice($log->inserted + $log->updated, $yearLabel, $where, $place)
            : 'Feriados de '.$yearLabel.' já estavam sincronizados neste mês.';

        if ($roll['series'] > 0) {
            $through = Carbon::parse($roll['through'])->format('d/m/Y');
            $notice .= ' Recorrências atualizadas até '.$through.': '.$roll['series'].' séries, '.$roll['dates'].' datas novas.';
        }

        $this->holidayNotice = $notice;
    }

    public function render(
        AgendaReadQuery $query,
        AgendaMonthLayout $monthLayout,
        AgendaWeekLayout $weekLayout,
        AgendaYearLayout $yearLayout,
    ) {
        $this->authorize('viewAny', Event::class);
        $this->rememberListUrl();
        $this->sanitize();
        $this->normalizeCursor();

        $user = auth()->user();
        app(RecurrenceHorizon::class)->extendOpenSeries(
            app(OrganizationalContextService::class)->activeRegionalId()
        );
        $result = $this->read($query, $user);

        $showPeriod = $this->listMode !== 'series';
        $regional = $result->regionalId
            ? Regional::query()->find($result->regionalId, ['id', 'name', 'slug'])
            : null;

        $canUpdate = [];
        $pendingEvents = [];
        $pendingSeen = [];
        foreach ($result->entries() as $event) {
            $editId = $event->agendaEditId();
            if ($user->can('update', $event)) {
                $canUpdate[$editId] = true;
            }
            if ($event->effectiveStatus() !== 'pending_approval' || isset($pendingSeen[$editId])) {
                continue;
            }
            $pendingSeen[$editId] = true;
            $pendingEvents[] = [
                'editId' => $editId,
                'title' => $event->displayTitle(),
                'when' => $event->starts_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'Data não informada',
                'canUpdate' => $user->can('update', $event),
            ];
        }

        $reportUrl = $user->isSuperAdmin() || $user->can('visualizar_relatorios')
            ? route('secretaria.agenda-report', ['ano' => $this->resolvedCursor()->year])
            : null;

        $showHolidays = $this->view !== 'list' && $this->view !== 'year' && $this->listMode !== 'series';
        $holidaysByDate = $showHolidays
            ? app(AgendaHolidayMarkers::class)->forRange($result->rangeStart, $result->rangeEnd, $result->regionalId)
            : [];

        $periodLabel = match ($this->view) {
            'week' => $weekLayout->label($result),
            'year' => $yearLayout->yearLabel($result),
            'list' => $result->window === AgendaReadCriteria::WINDOW_RANGE
                ? $result->rangeStart->format('d/m/Y').' a '.$result->rangeEnd->copy()->subDay()->format('d/m/Y')
                : $yearLayout->yearLabel($result),
            default => $monthLayout->monthLabel($result),
        };

        $chartPeriod = in_array($this->view, ['month', 'year'], true);
        $activeDisplayMode = match ($this->view) {
            'agenda' => 'agenda',
            'month', 'year' => $this->yearChart,
            default => null,
        };
        $showDisplayModes = in_array($this->view, ['month', 'agenda', 'year'], true);
        $showMonthGrid = $this->view === 'month' && $this->yearChart === 'calendario';
        $showChartPartial = ($this->view === 'year')
            || ($this->view === 'month' && $this->yearChart !== 'calendario');
        $hideSeriesToggle = $this->view === 'year'
            || ($this->view === 'month' && $this->yearChart !== 'calendario');

        return view('livewire.agenda.event-list', [
            'result' => $result,
            'events' => $result->items,
            'activeRegional' => $regional,
            'eventTypes' => EventType::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
            'showPeriod' => $showPeriod,
            'periodLabel' => $periodLabel,
            'showDisplayModes' => $showDisplayModes,
            'activeDisplayMode' => $activeDisplayMode,
            'showMonthGrid' => $showMonthGrid,
            'showChartPartial' => $showChartPartial,
            'hideSeriesToggle' => $hideSeriesToggle,
            'weeks' => $showMonthGrid ? $monthLayout->grid($result) : [],
            ...$this->agendaPagination($this->view === 'agenda' ? $monthLayout->agenda($result) : []),
            'yearMonths' => $this->view === 'year' && $this->yearChart === 'calendario' ? $yearLayout->mural($result) : [],
            'yearBoard' => $chartPeriod && $this->yearChart === 'board' ? $yearLayout->board($result) : [],
            'yearTable' => [],
            'yearGantt' => $chartPeriod && $this->yearChart === 'gantt'
                ? $yearLayout->gantt($result)
                : ['conflictCount' => 0, 'cards' => [], 'months' => [], 'todayPct' => null, 'lanes' => []],
            'yearCronograma' => $chartPeriod && $this->yearChart === 'cronograma'
                ? $yearLayout->cronograma($result)
                : ['months' => [], 'todayPct' => null, 'rows' => []],
            'yearPlanejamento' => $chartPeriod && $this->yearChart === 'planejamento'
                ? $yearLayout->planejamento($result)
                : ['months' => [], 'todayPct' => null, 'rows' => []],
            'weekDays' => $this->view === 'week' ? $weekLayout->days($result) : [],
            'weekHours' => $weekLayout->hours(),
            'weekBlocks' => $this->view === 'week' ? $weekLayout->blocks($result) : [],
            'canUpdate' => $canUpdate,
            'pendingEvents' => $pendingEvents,
            'reportUrl' => $reportUrl,
            'reportYear' => $this->resolvedCursor()->year,
            'canCreate' => $user->can('create', Event::class),
            'canBulkDelete' => $user->can('deleteAny', Event::class),
            'canBulkEdit' => $user->can('updateAny', Event::class),
            'holidaysByDate' => $holidaysByDate,
            'periodHasHoliday' => $holidaysByDate !== [],
            'holidaySync' => HolidaySyncLog::query()->where('status', 'success')->latest('ran_at')->first(),
        ]);
    }

    protected function read(AgendaReadQuery $query, $user): AgendaReadResult
    {
        try {
            $invalid = $this->periodInvalid;
            $result = $query->read($user, $this->criteria());
            $this->periodInvalid = $invalid;

            return $result;
        } catch (InvalidAgendaReadCriteria) {
            $this->periodInvalid = true;
            $this->cursor = now()->toDateString();

            return $query->read($user, $this->criteria());
        }
    }

    protected function criteria(): AgendaReadCriteria
    {
        $typeId = $this->typeId();
        $status = in_array($this->statusFilter, ['draft', 'pending_approval', 'published', 'cancelled', 'rejected'], true)
            ? $this->statusFilter
            : '';

        if ($this->listMode === 'series') {
            return new AgendaReadCriteria(
                mode: AgendaReadCriteria::MODE_SERIES,
                search: $this->search,
                eventTypeId: $typeId,
                channel: $this->channelFilter,
                status: $status,
                page: $this->getPage(),
                perPage: $this->paginatePerPage(),
                hidePast: $this->hidePast,
            );
        }

        if ($this->view === 'list') {
            $period = $this->listPeriod();

            return new AgendaReadCriteria(
                mode: AgendaReadCriteria::MODE_OCCURRENCES,
                window: $period ? AgendaReadCriteria::WINDOW_RANGE : AgendaReadCriteria::WINDOW_YEAR,
                cursor: $this->resolvedCursor()->toDateString(),
                search: $this->search,
                eventTypeId: $typeId,
                channel: $this->channelFilter,
                status: $status,
                page: $this->getPage(),
                perPage: $this->paginatePerPage(),
                hidePast: $this->hidePast,
                from: $period[0] ?? null,
                until: $period[1] ?? null,
            );
        }

        $window = match ($this->view) {
            'week' => $this->calSpan === 15
                ? AgendaReadCriteria::WINDOW_DAYS15
                : AgendaReadCriteria::WINDOW_WEEK,
            'year' => AgendaReadCriteria::WINDOW_YEAR,
            default => AgendaReadCriteria::WINDOW_MONTH,
        };

        return new AgendaReadCriteria(
            mode: AgendaReadCriteria::MODE_OCCURRENCES,
            window: $window,
            cursor: $this->resolvedCursor()->toDateString(),
            search: $this->search,
            eventTypeId: $typeId,
            channel: $this->channelFilter,
            status: $status,
            hidePast: $this->hidePast,
        );
    }

    /**
     * Período livre da Lista. Só "De": até o fim desse ano; só "Até": desde o início desse ano.
     * Inválido ou acima de um ano: avisa e cai no ano inteiro do cursor.
     *
     * @return array{0: string, 1: string}|null
     */
    protected function listPeriod(): ?array
    {
        $this->periodError = '';
        if ($this->dateFrom === '' && $this->dateUntil === '') {
            return null;
        }

        $from = $this->parseDay($this->dateFrom);
        $until = $this->parseDay($this->dateUntil);
        if (($this->dateFrom !== '' && ! $from) || ($this->dateUntil !== '' && ! $until)) {
            $this->periodError = 'Data inválida no período. Mostrando o ano inteiro.';

            return null;
        }

        $from ??= $until->copy()->startOfYear();
        $until ??= $from->copy()->endOfYear()->startOfDay();

        if ($until->lessThan($from)) {
            $this->periodError = 'A data "Até" é anterior a "De". Mostrando o ano inteiro.';

            return null;
        }

        if ($from->diffInDays($until) >= AgendaReadQuery::MAX_YEAR_RANGE_DAYS) {
            $this->periodError = 'O período pode ter no máximo 1 ano. Mostrando o ano inteiro.';

            return null;
        }

        return [$from->toDateString(), $until->toDateString()];
    }

    protected function parseDay(string $value): ?Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $day = Carbon::createFromFormat('!Y-m-d', $value, config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }

        return $day && $day->toDateString() === $value ? $day : null;
    }

    protected function typeId(): ?int
    {
        if ($this->typeFilter === '' || $this->typeFilter === '0') {
            return null;
        }

        return (int) $this->typeFilter;
    }

    protected function normalizeCursor(): void
    {
        if ($this->cursor === '') {
            $this->periodInvalid = false;

            return;
        }

        try {
            Carbon::parse($this->cursor, config('app.timezone'));
            $this->periodInvalid = false;
        } catch (\Throwable) {
            $this->periodInvalid = true;
            $this->cursor = now()->toDateString();
        }
    }

    protected function resolvedCursor(): Carbon
    {
        try {
            return $this->cursor !== ''
                ? Carbon::parse($this->cursor, config('app.timezone'))
                : now();
        } catch (\Throwable) {
            return now();
        }
    }

    /**
     * @param  array{city: ?string, state: ?string}  $where
     */
    protected function holidayNotice(int $count, string $yearLabel, array $where, RegionalHolidayPlace $place): string
    {
        $tail = ' Eles aparecem no calendário e ficam fora da lista.';
        if ($where['state'] === null) {
            return 'Feriados nacionais de '.$yearLabel.' cadastrados ('.$count.'). O local da regional não tem UF, então o feriado estadual não aparece.';
        }

        $placeLabel = $where['city']
            ? $where['city'].' ('.$place->stateLabel($where['state']).')'
            : $place->stateLabel($where['state']);

        return $count.' feriados de '.$yearLabel.' cadastrados para '.$placeLabel.': nacionais e o estadual.'.$tail;
    }

    /**
     * @param  list<array<string, mixed>>  $allDays
     * @return array{agendaDays:list<array<string, mixed>>, agendaTotalDays:int, agendaTotalPages:int, agendaPageCurrent:int, agendaFrom:int, agendaTo:int}
     */
    protected function agendaPagination(array $allDays): array
    {
        $totalDays = count($allDays);
        $perPage = self::AGENDA_DAYS_PER_PAGE;
        $totalPages = max(1, (int) ceil($totalDays / $perPage));
        $page = min(max(1, $this->agendaPage), $totalPages);
        $this->agendaPage = $page;

        $slice = $totalDays === 0
            ? []
            : array_values(array_slice($allDays, ($page - 1) * $perPage, $perPage));

        $from = $totalDays === 0 ? 0 : (($page - 1) * $perPage) + 1;
        $to = $totalDays === 0 ? 0 : min($totalDays, $page * $perPage);

        return [
            'agendaDays' => $slice,
            'agendaTotalDays' => $totalDays,
            'agendaTotalPages' => $totalPages,
            'agendaPageCurrent' => $page,
            'agendaFrom' => $from,
            'agendaTo' => $to,
        ];
    }

    protected function rememberListUrl(): void
    {
        $page = $this->getPage();

        AgendaListReturn::remember([
            'view' => $this->view !== 'list' ? $this->view : null,
            'list' => $this->listMode !== 'occurrences' ? $this->listMode : null,
            'ychart' => $this->yearChart !== 'calendario' ? $this->yearChart : null,
            'span' => $this->calSpan !== 7 ? $this->calSpan : null,
            'cursor' => $this->cursor,
            'search' => $this->search,
            'typeFilter' => $this->typeFilter,
            'channelFilter' => $this->channelFilter,
            'statusFilter' => $this->statusFilter,
            'ocultar_passados' => $this->hidePast ? 1 : null,
            'de' => $this->dateFrom,
            'ate' => $this->dateUntil,
            'apage' => $this->agendaPage > 1 ? $this->agendaPage : null,
            'page' => $page > 1 ? $page : null,
        ]);
    }

    protected function sanitize(): void
    {
        if (! in_array($this->view, ['week', 'list', 'month', 'agenda', 'year'], true)) {
            $this->view = 'list';
        }

        if (! in_array($this->listMode, ['occurrences', 'series'], true)) {
            $this->listMode = 'occurrences';
        }

        if ($this->view === 'year') {
            $this->listMode = 'occurrences';
        }

        if ($this->yearChart === 'table') {
            $this->yearChart = 'calendario';
            if ($this->view === 'year' || $this->view === 'month') {
                $this->view = 'list';
            }
        }
        if (! in_array($this->yearChart, ['calendario', 'board', 'gantt', 'cronograma', 'planejamento'], true)) {
            $this->yearChart = 'calendario';
        }

        if (! in_array($this->calSpan, [7, 15], true)) {
            $this->calSpan = 7;
        }

        if ($this->agendaPage < 1) {
            $this->agendaPage = 1;
        }

        if (in_array($this->statusFilter, ['cancelled', 'rejected'], true)) {
            $this->statusFilter = '';
        }
    }
}
