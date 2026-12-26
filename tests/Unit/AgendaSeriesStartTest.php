<?php

namespace Tests\Unit;

use App\Services\Recurrence\AgendaSeriesStart;
use App\Services\Recurrence\MonthlyNthRecurrencePlanner;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class AgendaSeriesStartTest extends TestCase
{
    private AgendaSeriesStart $seriesStart;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seriesStart = new AgendaSeriesStart(new MonthlyNthRecurrencePlanner);
    }

    public function test_open_sunday_moves_to_the_next_second_friday_when_this_month_already_passed(): void
    {
        $aligned = $this->seriesStart->alignOpenStart(
            Carbon::parse('2026-12-27 09:45:00'),
            Carbon::parse('2026-12-27 11:45:00'),
            $this->secondFriday(),
            Carbon::parse('2026-12-26 12:00:00'),
        );

        $this->assertSame('2027-01-08 09:45:00', $aligned->format('Y-m-d H:i:s'));
    }

    public function test_open_date_prefers_the_rule_day_in_the_same_month(): void
    {
        $aligned = $this->seriesStart->alignOpenStart(
            Carbon::parse('2027-09-26 09:00:00'),
            Carbon::parse('2027-09-26 11:00:00'),
            [
                'nth' => 4,
                'weekday' => 6,
                'months' => ['type' => 'all', 'list' => []],
            ],
            Carbon::parse('2026-12-26 12:00:00'),
        );

        $this->assertSame('2027-09-25 09:00:00', $aligned->format('Y-m-d H:i:s'));
    }

    public function test_passed_series_date_stays_as_history(): void
    {
        $start = Carbon::parse('2026-01-03 18:30:00');
        $aligned = $this->seriesStart->alignOpenStart(
            $start,
            Carbon::parse('2026-01-03 20:30:00'),
            [
                'nth' => 2,
                'weekday' => 6,
                'months' => ['type' => 'all', 'list' => []],
            ],
            Carbon::parse('2026-12-26 12:00:00'),
        );

        $this->assertTrue($aligned->equalTo($start));
    }

    public function test_matching_open_date_is_left_alone(): void
    {
        $start = Carbon::parse('2027-01-08 09:00:00');
        $aligned = $this->seriesStart->alignOpenStart(
            $start,
            Carbon::parse('2027-01-08 11:00:00'),
            $this->secondFriday(),
            Carbon::parse('2026-12-26 12:00:00'),
        );

        $this->assertTrue($aligned->equalTo($start));
        $this->assertTrue($this->seriesStart->matchesStart($start, $this->secondFriday()));
    }

    /**
     * @return array{nth:int,weekday:int,months:array{type:string,list:array<int, int>}}
     */
    private function secondFriday(): array
    {
        return [
            'nth' => 2,
            'weekday' => 5,
            'months' => ['type' => 'all', 'list' => []],
        ];
    }
}
