<?php

namespace App\Services\Recurrence;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Primeira ocorrência de uma série «énésimo dia da semana» dentro de um ano.
 * A data não é digitada: sai de nth + dia da semana + meses.
 */
class AgendaSeriesStart
{
    public function __construct(
        protected MonthlyNthRecurrencePlanner $planner,
    ) {}

    /**
     * @param  array{nth:int,weekday:int,months?:array<string, mixed>}  $recurrence
     */
    public function firstInYear(int $year, string $time, array $recurrence): Carbon
    {
        $nth = (int) ($recurrence['nth'] ?? 0);
        $weekday = (int) ($recurrence['weekday'] ?? 0);
        $months = $recurrence['months'] ?? ['type' => MonthlyNthRecurrencePlanner::MONTH_FILTER_ALL];

        for ($month = 1; $month <= 12; $month++) {
            if (! $this->planner->monthMatchesFilter($month, $months)) {
                continue;
            }

            $day = $this->planner->nthWeekdayOfMonth($year, $month, $weekday, $nth);
            if ($day === null) {
                continue;
            }

            return $day->setTimeFromTimeString($this->normalizeTime($time));
        }

        throw new InvalidArgumentException("Nenhuma ocorrência em {$year} para a regra informada.");
    }

    /**
     * @param  array{nth?:int,weekday?:int,months?:array<string, mixed>}  $recurrence
     */
    public function matchesStart(CarbonInterface $start, array $recurrence): bool
    {
        if (! $this->configIsComplete($recurrence)) {
            return false;
        }

        $slot = $this->slotOnMonth(
            (int) $start->year,
            (int) $start->month,
            $recurrence,
            $start->toTimeString(),
        );

        return $slot !== null && $slot->equalTo(Carbon::parse($start));
    }

    /**
     * Ajusta o início da série à regra mensal enquanto essa data ainda não passou.
     * Prefere o dia da regra no mesmo mês; se esse dia já passou, usa a próxima data válida.
     *
     * @param  array{nth?:int,weekday?:int,months?:array<string, mixed>}  $recurrence
     */
    public function alignOpenStart(
        CarbonInterface $start,
        CarbonInterface $end,
        array $recurrence,
        CarbonInterface $now,
    ): Carbon {
        $current = Carbon::parse($start);

        if (Carbon::parse($end)->lte($now) || ! $this->configIsComplete($recurrence)) {
            return $current;
        }

        if ($this->matchesStart($current, $recurrence)) {
            return $current;
        }

        $time = $current->toTimeString();
        $sameMonth = $this->slotOnMonth((int) $current->year, (int) $current->month, $recurrence, $time);
        if ($sameMonth !== null && $sameMonth->gte($now)) {
            return $sameMonth;
        }

        $cursor = $current->copy()->startOfMonth()->addMonthNoOverflow();
        for ($i = 0; $i < 36; $i++) {
            $slot = $this->slotOnMonth((int) $cursor->year, (int) $cursor->month, $recurrence, $time);
            if ($slot !== null && $slot->gte($now)) {
                return $slot;
            }
            $cursor->addMonthNoOverflow();
        }

        return $current;
    }

    /**
     * @param  array{nth?:int,weekday?:int,months?:array<string, mixed>}  $recurrence
     */
    public function configIsComplete(array $recurrence): bool
    {
        $nth = (int) ($recurrence['nth'] ?? 0);
        if (! in_array($nth, [-1, 1, 2, 3, 4, 5], true)) {
            return false;
        }

        if (! array_key_exists('weekday', $recurrence)) {
            return false;
        }

        $weekday = (int) $recurrence['weekday'];
        if ($weekday < 0 || $weekday > 6) {
            return false;
        }

        $months = $recurrence['months'] ?? ['type' => MonthlyNthRecurrencePlanner::MONTH_FILTER_ALL];
        if (! is_array($months)) {
            return false;
        }

        $type = (string) ($months['type'] ?? MonthlyNthRecurrencePlanner::MONTH_FILTER_ALL);
        if ($type === MonthlyNthRecurrencePlanner::MONTH_FILTER_LIST) {
            $list = array_values(array_filter(array_map('intval', $months['list'] ?? []), fn (int $month): bool => $month >= 1 && $month <= 12));

            return $list !== [];
        }

        return in_array($type, [
            MonthlyNthRecurrencePlanner::MONTH_FILTER_ALL,
            MonthlyNthRecurrencePlanner::MONTH_FILTER_EVEN,
            MonthlyNthRecurrencePlanner::MONTH_FILTER_ODD,
        ], true);
    }

    /**
     * @param  array{nth?:int,weekday?:int,months?:array<string, mixed>}  $recurrence
     */
    protected function slotOnMonth(int $year, int $month, array $recurrence, string $time): ?Carbon
    {
        $months = $recurrence['months'] ?? ['type' => MonthlyNthRecurrencePlanner::MONTH_FILTER_ALL];
        if (! $this->planner->monthMatchesFilter($month, is_array($months) ? $months : [])) {
            return null;
        }

        $day = $this->planner->nthWeekdayOfMonth(
            $year,
            $month,
            (int) ($recurrence['weekday'] ?? 0),
            (int) ($recurrence['nth'] ?? 0),
        );

        return $day?->setTimeFromTimeString($this->normalizeTime($time));
    }

    private function normalizeTime(string $time): string
    {
        $time = trim($time);
        if (preg_match('/^\d{1,2}:\d{2}$/', $time) === 1) {
            return $time.':00';
        }

        return $time;
    }
}
