<?php

namespace Tests\Unit;

use App\Services\Agenda\EventSchedulePeriod;
use PHPUnit\Framework\TestCase;

class EventSchedulePeriodTest extends TestCase
{
    private EventSchedulePeriod $period;

    protected function setUp(): void
    {
        parent::setUp();
        $this->period = new EventSchedulePeriod;
    }

    public function test_moving_the_start_keeps_the_same_period(): void
    {
        $synced = $this->period->reconcile(
            '2026-12-27T09:00',
            '2026-12-27T11:00',
            '2027-01-08T09:00',
            '2026-12-27T11:00',
        );

        $this->assertSame('2027-01-08T09:00', $synced['starts_at']);
        $this->assertSame('2027-01-08T11:00', $synced['ends_at']);
    }

    public function test_overnight_period_moves_the_end_date_too(): void
    {
        $synced = $this->period->reconcile(
            '2027-01-08T22:00',
            '2027-01-09T01:00',
            '2027-01-09T22:00',
            '2027-01-09T01:00',
        );

        $this->assertSame('2027-01-09T22:00', $synced['starts_at']);
        $this->assertSame('2027-01-10T01:00', $synced['ends_at']);
    }

    public function test_changing_start_and_end_together_keeps_the_new_period(): void
    {
        $synced = $this->period->reconcile(
            '2026-12-27T09:00',
            '2026-12-27T11:00',
            '2026-12-28T10:00',
            '2026-12-28T13:30',
        );

        $this->assertSame('2026-12-28T10:00', $synced['starts_at']);
        $this->assertSame('2026-12-28T13:30', $synced['ends_at']);
    }

    public function test_an_end_before_the_new_start_is_rebuilt_from_the_period(): void
    {
        $synced = $this->period->reconcile(
            '2026-12-30T09:00',
            '2026-12-30T11:00',
            '2026-12-30T09:00',
            '2026-12-27T11:00',
        );

        $this->assertSame('2026-12-30T09:00', $synced['starts_at']);
        $this->assertSame('2026-12-30T11:00', $synced['ends_at']);
    }

    public function test_changing_only_the_end_does_not_move_the_start(): void
    {
        $synced = $this->period->reconcile(
            '2026-12-27T09:00',
            '2026-12-27T11:00',
            '2026-12-27T09:00',
            '2026-12-27T12:15',
        );

        $this->assertSame('2026-12-27T09:00', $synced['starts_at']);
        $this->assertSame('2026-12-27T12:15', $synced['ends_at']);
    }
}
