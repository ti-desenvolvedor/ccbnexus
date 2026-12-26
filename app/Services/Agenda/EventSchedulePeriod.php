<?php

namespace App\Services\Agenda;

use Carbon\Carbon;

/**
 * Mantém o intervalo entre início e fim quando a data do evento muda.
 */
class EventSchedulePeriod
{
    public const DEFAULT_SECONDS = 7200;

    /**
     * @return array{starts_at: string, ends_at: string}
     */
    public function reconcile(string $previousStart, string $previousEnd, string $start, string $end): array
    {
        if ($start === '') {
            return ['starts_at' => $start, 'ends_at' => $end];
        }

        try {
            $newStart = Carbon::parse($start);
        } catch (\Throwable) {
            return ['starts_at' => $start, 'ends_at' => $end];
        }

        $previousStartAt = $this->parseOrNull($previousStart);
        $previousEndAt = $this->parseOrNull($previousEnd);
        $newEnd = $this->parseOrNull($end);

        $startChanged = $previousStartAt === null || ! $newStart->equalTo($previousStartAt);
        $endUnchanged = $newEnd !== null && $previousEndAt !== null && $newEnd->equalTo($previousEndAt);
        $endInvalid = $newEnd === null || ! $newEnd->gt($newStart);

        if ($endInvalid || ($startChanged && $endUnchanged)) {
            $newEnd = $newStart->copy()->addSeconds($this->durationSeconds($previousStartAt, $previousEndAt));
        }

        return [
            'starts_at' => $newStart->format('Y-m-d\TH:i'),
            'ends_at' => $newEnd?->format('Y-m-d\TH:i') ?? $end,
        ];
    }

    public function durationSeconds(?Carbon $start, ?Carbon $end): int
    {
        if ($start === null || $end === null || ! $end->gt($start)) {
            return self::DEFAULT_SECONDS;
        }

        return max(60, (int) round($start->diffInSeconds($end)));
    }

    public function endAfterKeepingDuration(Carbon $newStart, Carbon $previousStart, Carbon $previousEnd): Carbon
    {
        return $newStart->copy()->addSeconds($this->durationSeconds($previousStart, $previousEnd));
    }

    protected function parseOrNull(string $value): ?Carbon
    {
        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
