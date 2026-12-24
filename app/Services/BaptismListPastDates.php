<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\BaptismListReportItem;
use Carbon\Carbon;

/**
 * Lista em revisão só mostra datas de hoje em diante; a lista aprovada fica como foi aprovada.
 */
class BaptismListPastDates
{
    /** Hoje no fuso da regional, no mesmo relógio em que os eventos são gravados. */
    public static function today(): Carbon
    {
        return Carbon::parse(now(BaptismListDocumentBlocks::DISPLAY_TIMEZONE)->toDateString());
    }

    public function prune(BaptismListReport $report): int
    {
        if ($report->status !== BaptismListReport::STATUS_DRAFT) {
            return 0;
        }

        $today = self::today()->toDateString();
        $past = $report->items()
            ->where('source_type', 'event')
            ->get()
            ->filter(function (BaptismListReportItem $item) use ($today) {
                $startsAt = (string) ($item->payload['starts_at'] ?? '');

                return $startsAt !== '' && substr($startsAt, 0, 10) < $today;
            });

        if ($past->isEmpty()) {
            return 0;
        }

        BaptismListReportItem::query()->whereKey($past->modelKeys())->delete();
        $report->unsetRelation('items');

        activity()
            ->performedOn($report)
            ->event('baptism_list_past_dates_removed')
            ->withProperties([
                'revision' => $report->revision,
                'regional_id' => $report->regional_id,
                'removed' => $past->count(),
                'dates' => $past->map(fn (BaptismListReportItem $item) => $item->payload['date'] ?? null)->filter()->values()->all(),
            ])
            ->log('Datas que já passaram saíram da lista em revisão');

        return $past->count();
    }
}
