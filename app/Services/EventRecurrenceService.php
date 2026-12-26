<?php

namespace App\Services;

use App\Models\Event;
use App\Services\Agenda\EventSchedulePeriod;
use App\Services\Recurrence\AgendaSeriesStart;
use App\Services\Recurrence\MonthlyNthRecurrencePlanner;
use App\Services\Recurrence\YearlyRecurrencePlanner;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EventRecurrenceService
{
    public const MAX_YEARLY_CHILD_OCCURRENCES = 100;

    /** Cobre o ano da série e o ano seguinte (semanal). */
    public const MAX_WEEKLY_CHILD_OCCURRENCES = 120;

    /** Campos copiados do pai para cada ocorrência. */
    protected const SERIES_FIELDS = [
        'regional_id',
        'administration_id',
        'title',
        'description',
        'event_type_id',
        'location_id',
        'meeting_room_id',
        'status',
        'created_by',
        'attendance_mode',
        'expected_attendees',
        'needs_sound_controller',
        'needs_av',
        'needs_parking',
        'needs_meals',
        'meal_coffee',
        'meal_lunch',
        'meal_snack',
        'meal_dinner',
        'needs_nursing',
        'needs_valet',
        'needs_other_materials',
        'other_materials_note',
        'include_on_baptism_list',
        'has_libras',
        'report_color',
        'whatsapp_enabled',
        'whatsapp_notice_template_id',
        'dress_code',
        'meta',
    ];

    public function __construct(
        protected MonthlyNthRecurrencePlanner $monthlyNth,
        protected YearlyRecurrencePlanner $yearly,
        protected AgendaSeriesStart $seriesStart,
        protected EventSchedulePeriod $schedulePeriod,
    ) {}

    /**
     * Enquanto a data da série ainda não passou, o início mensal acompanha a regra.
     * Datas já encerradas ficam como histórico. O mesmo evento continua editável.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function alignOpenSeriesStart(array $data, ?Event $existing = null): array
    {
        $frequency = array_key_exists('recurrence_frequency', $data)
            ? $data['recurrence_frequency']
            : $existing?->recurrence_frequency;

        if ($frequency !== 'monthly_nth') {
            return $data;
        }

        $config = array_key_exists('recurrence_config', $data)
            ? $data['recurrence_config']
            : $existing?->recurrence_config;

        if (! is_array($config) || ! $this->seriesStart->configIsComplete($config)) {
            return $data;
        }

        $startsAt = $data['starts_at'] ?? $existing?->starts_at;
        $endsAt = $data['ends_at'] ?? $existing?->ends_at;
        if ($startsAt === null || $startsAt === '' || $endsAt === null || $endsAt === '') {
            return $data;
        }

        try {
            $start = Carbon::parse($startsAt);
            $end = Carbon::parse($endsAt);
        } catch (\Throwable) {
            return $data;
        }

        $aligned = $this->seriesStart->alignOpenStart($start, $end, $config, now());
        if ($aligned->equalTo($start)) {
            return $data;
        }

        $data['starts_at'] = $aligned;
        $data['ends_at'] = $this->schedulePeriod->endAfterKeepingDuration($aligned, $start, $end);

        return $data;
    }

    /**
     * Gera ocorrências filhas (semanal ou mensal «énésimo dia da semana») até recurrence_until ou limite.
     */
    public function syncWeeklyOccurrences(Event $event): void
    {
        if ($event->is_occurrence || $event->parent_event_id) {
            return;
        }

        $hasWeekly = $event->recurrence_frequency === 'weekly' && $event->recurrence_until;
        $hasMonthlyNth = $event->recurrence_frequency === 'monthly_nth'
            && $event->recurrence_until
            && is_array($event->recurrence_config)
            && $this->monthlyNthConfigIsComplete($event->recurrence_config);

        $hasYearly = $event->recurrence_frequency === 'yearly'
            && $event->recurrence_until
            && is_array($event->recurrence_config)
            && $this->yearlyConfigIsComplete($event->recurrence_config);

        if (! $hasWeekly && ! $hasMonthlyNth && ! $hasYearly) {
            Event::query()
                ->where('parent_event_id', $event->id)
                ->where('is_occurrence', true)
                ->delete();

            return;
        }

        if ($hasWeekly) {
            $this->syncWeeklySeries($event);

            return;
        }

        if ($hasYearly) {
            $this->syncYearlySeries($event);

            return;
        }

        $this->syncMonthlyNthSeries($event);
    }

    public function countPlannedWeeklyOccurrences(
        \DateTimeInterface|string $startsAt,
        \DateTimeInterface|string $untilDate,
        int $intervalWeeks = 1,
    ): int {
        $intervalWeeks = max(1, min(12, $intervalWeeks));
        $start = Carbon::parse($startsAt);
        $until = Carbon::parse($untilDate)->endOfDay();
        $cursor = $start->copy()->addWeeks($intervalWeeks);
        $max = $this->weeklyLimit($start, $until, $intervalWeeks);
        $n = 0;

        while ($cursor->lte($until) && $n < $max) {
            $n++;
            $cursor->addWeeks($intervalWeeks);
        }

        return $n;
    }

    /**
     * @param  array{nth:int,weekday:int,months:array{type:string,list?:array<int>}}  $config
     */
    public function countPlannedMonthlyNthOccurrences(
        \DateTimeInterface|string $parentStartsAt,
        \DateTimeInterface|string $untilDate,
        array $config,
    ): int {
        if (! $this->monthlyNthConfigIsComplete($config)) {
            return 0;
        }

        return $this->monthlyNth->countOccurrences(
            Carbon::parse($parentStartsAt),
            Carbon::parse($untilDate)->endOfDay(),
            $config,
            52,
        );
    }

    /**
     * @param  array{interval_years?:int}  $config
     */
    public function countPlannedYearlyOccurrences(
        \DateTimeInterface|string $parentStartsAt,
        \DateTimeInterface|string $untilDate,
        array $config,
    ): int {
        if (! $this->yearlyConfigIsComplete($config)) {
            return 0;
        }

        return $this->yearly->countOccurrences(
            Carbon::parse($parentStartsAt),
            Carbon::parse($untilDate)->endOfDay(),
            $config,
            self::MAX_YEARLY_CHILD_OCCURRENCES,
        );
    }

    protected function yearlyConfigIsComplete(array $config): bool
    {
        $y = (int) ($config['interval_years'] ?? 0);

        return $y >= 1 && $y <= 50;
    }

    protected function monthlyNthConfigIsComplete(array $config): bool
    {
        if (! isset($config['nth'], $config['weekday'], $config['months'])) {
            return false;
        }

        $months = $config['months'];
        if (! is_array($months)) {
            return false;
        }

        if (isset($months['type'])) {
            if ($months['type'] === MonthlyNthRecurrencePlanner::MONTH_FILTER_LIST) {
                return isset($months['list']) && is_array($months['list']) && $months['list'] !== [];
            }

            return in_array($months['type'], [
                MonthlyNthRecurrencePlanner::MONTH_FILTER_ALL,
                MonthlyNthRecurrencePlanner::MONTH_FILTER_EVEN,
                MonthlyNthRecurrencePlanner::MONTH_FILTER_ODD,
            ], true);
        }

        if (isset($months['modes']) && is_array($months['modes'])) {
            $modes = array_values(array_unique(array_map(static fn ($m): string => (string) $m, $months['modes'])));
            if ($modes === []) {
                return false;
            }
            if (in_array(MonthlyNthRecurrencePlanner::MONTH_FILTER_ALL, $modes, true)) {
                return true;
            }
            if (in_array(MonthlyNthRecurrencePlanner::MONTH_FILTER_LIST, $modes, true)) {
                return isset($months['list']) && is_array($months['list']) && $months['list'] !== [];
            }

            return true;
        }

        return false;
    }

    protected function syncWeeklySeries(Event $event): void
    {
        DB::transaction(function () use ($event) {
            Event::query()
                ->where('parent_event_id', $event->id)
                ->where('is_occurrence', true)
                ->delete();

            $event->loadMissing('publicPositions');
            $positionIds = $event->publicPositions->pluck('id')->all();

            $start = Carbon::parse($event->starts_at);
            $duration = $start->diffInSeconds(Carbon::parse($event->ends_at));
            $until = Carbon::parse($event->recurrence_until)->endOfDay();
            $intervalWeeks = max(1, min(12, (int) ($event->recurrence_interval_weeks ?? 1)));
            $cursor = $start->copy()->addWeeks($intervalWeeks);
            $max = $this->weeklyLimit($start, $until, $intervalWeeks);
            $n = 0;

            while ($cursor->lte($until) && $n < $max) {
                $this->createOccurrence($event, $cursor->copy(), $duration, $positionIds);
                $cursor->addWeeks($intervalWeeks);
                $n++;
            }
        });
    }

    protected function syncMonthlyNthSeries(Event $event): void
    {
        $config = $event->recurrence_config ?? [];
        if (! $this->monthlyNthConfigIsComplete($config)) {
            Event::query()
                ->where('parent_event_id', $event->id)
                ->where('is_occurrence', true)
                ->delete();

            return;
        }

        DB::transaction(function () use ($event, $config) {
            Event::query()
                ->where('parent_event_id', $event->id)
                ->where('is_occurrence', true)
                ->delete();

            $event->loadMissing('publicPositions');
            $positionIds = $event->publicPositions->pluck('id')->all();

            $starts = $this->monthlyNth->occurrenceStarts(
                $event->starts_at,
                $event->recurrence_until,
                $config,
                52,
            );

            $duration = Carbon::parse($event->starts_at)->diffInSeconds(Carbon::parse($event->ends_at));

            foreach ($starts as $occStart) {
                $this->createOccurrence($event, $occStart->copy(), $duration, $positionIds);
            }
        });
    }

    protected function syncYearlySeries(Event $event): void
    {
        $config = $event->recurrence_config ?? [];
        if (! $this->yearlyConfigIsComplete($config)) {
            Event::query()
                ->where('parent_event_id', $event->id)
                ->where('is_occurrence', true)
                ->delete();

            return;
        }

        DB::transaction(function () use ($event, $config) {
            Event::query()
                ->where('parent_event_id', $event->id)
                ->where('is_occurrence', true)
                ->delete();

            $event->loadMissing('publicPositions');
            $positionIds = $event->publicPositions->pluck('id')->all();

            $starts = $this->yearly->occurrenceStarts(
                $event->starts_at,
                $event->recurrence_until,
                $config,
                self::MAX_YEARLY_CHILD_OCCURRENCES,
            );

            $duration = Carbon::parse($event->starts_at)->diffInSeconds(Carbon::parse($event->ends_at));

            foreach ($starts as $occStart) {
                $this->createOccurrence($event, $occStart->copy(), $duration, $positionIds);
            }
        });
    }

    /**
     * Alinha as ocorrências com a regra do pai sem recriar as que continuam válidas:
     * remove só as datas que saíram da regra (ou passaram de recurrence_until),
     * propaga os dados da série às restantes e cria as que faltam.
     * Escalas, confirmações e avisos das datas mantidas não se perdem.
     * Exceções (remarcadas/canceladas isoladamente) ficam enquanto a série for recorrente
     * e mantêm data, local e situação próprios.
     *
     * @return array{removed: int, created: int}
     */
    public function reconcileOccurrences(Event $event): array
    {
        if ($event->is_occurrence || $event->parent_event_id) {
            return ['removed' => 0, 'created' => 0];
        }

        $planned = collect($this->plannedChildStarts($event))
            ->map(fn (Carbon $at): string => $this->slotKey($at))
            ->flip();

        $removed = 0;
        DB::transaction(function () use ($event, $planned, &$removed) {
            $children = Event::query()
                ->where('parent_event_id', $event->id)
                ->where('is_occurrence', true)
                ->get(['id', 'starts_at', 'ends_at', 'status', 'recurrence_original_starts_at']);

            $stale = $children
                ->filter(function (Event $child) use ($planned): bool {
                    if ($planned->isEmpty()) {
                        return true;
                    }

                    return $child->recurrence_original_starts_at === null
                        && ! $planned->has($this->slotKey($child->starts_at));
                })
                ->pluck('id')
                ->all();

            if ($stale !== []) {
                $removed = Event::query()->whereKey($stale)->delete();
            }

            $kept = $children->reject(fn (Event $child): bool => in_array($child->id, $stale, true));
            $this->propagateSeriesFields($event, $kept);
        });

        return ['removed' => $removed, 'created' => $this->ensureOccurrences($event)];
    }

    /**
     * Cria ocorrências em falta até recurrence_until, sem apagar as que já existem.
     * O dia previsto de uma exceção não volta a ser criado.
     */
    public function ensureOccurrences(Event $event): int
    {
        if ($event->is_occurrence || $event->parent_event_id) {
            return 0;
        }

        $starts = $this->plannedChildStarts($event);
        if ($starts === []) {
            return 0;
        }

        $children = Event::query()
            ->where('parent_event_id', $event->id)
            ->where('is_occurrence', true)
            ->get(['id', 'starts_at', 'recurrence_original_starts_at']);

        $existing = $children
            ->whereNull('recurrence_original_starts_at')
            ->map(fn (Event $child): string => $this->slotKey($child->starts_at))
            ->flip();

        $exceptionDays = $children
            ->whereNotNull('recurrence_original_starts_at')
            ->map(fn (Event $child): string => Carbon::parse($child->recurrence_original_starts_at)->format('Y-m-d'))
            ->flip();

        $event->loadMissing('publicPositions');
        $positionIds = $event->publicPositions->pluck('id')->all();
        $duration = Carbon::parse($event->starts_at)->diffInSeconds(Carbon::parse($event->ends_at));
        $created = 0;

        foreach ($starts as $occStart) {
            if ($existing->has($this->slotKey($occStart)) || $exceptionDays->has($occStart->format('Y-m-d'))) {
                continue;
            }

            $this->createOccurrence($event, $occStart->copy(), $duration, $positionIds);
            $created++;
        }

        return $created;
    }

    /**
     * @return list<Carbon>
     */
    protected function plannedChildStarts(Event $event): array
    {
        if ($event->recurrence_frequency === 'weekly' && $event->recurrence_until) {
            $start = Carbon::parse($event->starts_at);
            $until = Carbon::parse($event->recurrence_until)->endOfDay();
            $intervalWeeks = max(1, min(12, (int) ($event->recurrence_interval_weeks ?? 1)));
            $cursor = $start->copy()->addWeeks($intervalWeeks);
            $max = $this->weeklyLimit($start, $until, $intervalWeeks);
            $starts = [];
            $n = 0;

            while ($cursor->lte($until) && $n < $max) {
                $starts[] = $cursor->copy();
                $cursor->addWeeks($intervalWeeks);
                $n++;
            }

            return $starts;
        }

        if ($event->recurrence_frequency === 'yearly'
            && $event->recurrence_until
            && is_array($event->recurrence_config)
            && $this->yearlyConfigIsComplete($event->recurrence_config)) {
            return $this->yearly->occurrenceStarts(
                $event->starts_at,
                $event->recurrence_until,
                $event->recurrence_config,
                self::MAX_YEARLY_CHILD_OCCURRENCES,
            );
        }

        if ($event->recurrence_frequency === 'monthly_nth'
            && $event->recurrence_until
            && is_array($event->recurrence_config)
            && $this->monthlyNthConfigIsComplete($event->recurrence_config)) {
            return $this->monthlyNth->occurrenceStarts(
                $event->starts_at,
                $event->recurrence_until,
                $event->recurrence_config,
                52,
            );
        }

        return [];
    }

    protected function weeklyLimit(Carbon $start, Carbon $until, int $intervalWeeks): int
    {
        $intervalWeeks = max(1, $intervalWeeks);
        $span = (int) ceil($start->floatDiffInWeeks($until) / $intervalWeeks);

        return min(self::MAX_WEEKLY_CHILD_OCCURRENCES, max(1, $span));
    }

    /**
     * Só os campos carregados no pai: um pai recém-criado não traz os defaults da BD,
     * e copiar null violaria colunas NOT NULL.
     *
     * @return array<string, mixed>
     */
    protected function seriesAttributes(Event $event): array
    {
        $loaded = array_intersect(self::SERIES_FIELDS, array_keys($event->getAttributes()));

        return $event->only(array_values($loaded));
    }

    protected function slotKey(\DateTimeInterface|string $at): string
    {
        return Carbon::parse($at)->format('Y-m-d H:i');
    }

    /**
     * @param  Collection<int, Event>  $children
     */
    protected function propagateSeriesFields(Event $event, Collection $children): void
    {
        if ($children->isEmpty()) {
            return;
        }

        $base = $this->seriesAttributes($event);
        $base['meta'] = $event->meta === null ? null : json_encode($event->meta);

        [$regular, $own] = $children->partition(
            fn (Event $child): bool => $child->recurrence_original_starts_at === null && $child->status !== 'cancelled'
        );

        if ($regular->isNotEmpty()) {
            Event::query()->whereKey($regular->pluck('id')->all())->update($base);

            $duration = Carbon::parse($event->starts_at)->diffInSeconds(Carbon::parse($event->ends_at));
            foreach ($regular as $child) {
                $ends = Carbon::parse($child->starts_at)->addSeconds($duration);
                if (! $ends->equalTo(Carbon::parse($child->ends_at))) {
                    Event::query()->whereKey($child->id)->update(['ends_at' => $ends]);
                }
            }
        }

        if ($own->isNotEmpty()) {
            Event::query()
                ->whereKey($own->pluck('id')->all())
                ->update(collect($base)->except(['location_id', 'meeting_room_id', 'status'])->all());
        }

        $event->loadMissing('publicPositions');
        $positionIds = $event->publicPositions->pluck('id')->all();
        $childIds = $children->pluck('id')->all();
        DB::table('event_public_position')->whereIn('event_id', $childIds)->delete();
        if ($positionIds !== []) {
            $now = now();
            $rows = [];
            foreach ($childIds as $childId) {
                foreach ($positionIds as $positionId) {
                    $rows[] = [
                        'event_id' => $childId,
                        'public_position_id' => $positionId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('event_public_position')->insert($chunk);
            }
        }
    }

    /**
     * @param  array<int>  $positionIds
     */
    protected function createOccurrence(Event $event, Carbon $occStart, int $durationSeconds, array $positionIds): void
    {
        $occEnd = $occStart->copy()->addSeconds($durationSeconds);
        $base = $this->seriesAttributes($event);

        $occ = Event::query()->create(array_merge($base, [
            'starts_at' => $occStart,
            'ends_at' => $occEnd,
            'parent_event_id' => $event->id,
            'is_occurrence' => true,
            'recurrence_frequency' => null,
            'recurrence_interval_weeks' => 1,
            'recurrence_until' => null,
            'recurrence_config' => null,
        ]));
        if ($positionIds !== []) {
            $occ->publicPositions()->sync($positionIds);
        }
    }
}
