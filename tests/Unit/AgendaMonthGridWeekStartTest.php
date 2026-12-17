<?php

namespace Tests\Unit;

use App\Services\Agenda\AgendaMonthLayout;
use App\Services\Agenda\AgendaReadResult;
use Carbon\Carbon;
use Tests\TestCase;

class AgendaMonthGridWeekStartTest extends TestCase
{
    public function test_month_grid_rows_start_on_monday_in_pt_br_locale(): void
    {
        app()->setLocale('pt_BR');
        Carbon::setLocale('pt_BR');
        $tz = config('app.timezone');

        $result = new AgendaReadResult(
            items: collect(),
            mode: 'occurrences',
            window: 'month',
            rangeStart: Carbon::create(2026, 12, 1, 0, 0, 0, $tz),
            rangeEnd: Carbon::create(2027, 1, 1, 0, 0, 0, $tz),
            regionalId: null,
            includesDrafts: false,
            truncated: false,
        );

        $weeks = app(AgendaMonthLayout::class)->grid($result);

        foreach ($weeks as $week) {
            $this->assertCount(7, $week);
            $this->assertTrue(Carbon::parse($week[0]['date'])->isMonday());
            $this->assertTrue(Carbon::parse($week[6]['date'])->isSunday());
        }
        $this->assertSame('2026-11-30', $weeks[0][0]['date']);
        $this->assertSame('2027-01-03', $weeks[array_key_last($weeks)][6]['date']);
    }
}
