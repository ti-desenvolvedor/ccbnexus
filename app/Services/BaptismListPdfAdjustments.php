<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Ajustes manuais do PDF/Word desta lista (agrupamento e modelo por secção, quebras e texto da coleta).
 */
class BaptismListPdfAdjustments
{
    /**
     * @return list<string>
     */
    public static function summary(?BaptismListReport $report): array
    {
        $lines = [];

        if (BaptismListSections::isCustom($report)) {
            $lines[] = 'Ordem das secções personalizada';
        }

        foreach (BaptismListGrouping::layouts($report) as $key => $mode) {
            if ($mode !== BaptismListGrouping::defaultMode($key)) {
                $lines[] = self::title($key, $report).': '.($mode === BaptismListGrouping::GROUPED ? 'agrupado' : 'desagrupado');
            }
        }

        foreach (BaptismListSectionModels::overrides($report) as $key => $values) {
            if (isset($values['model'])) {
                $lines[] = self::title($key, $report).': '.BaptismListSectionModels::label($values['model']);
            }
            if (isset($values['marking'])) {
                $lines[] = self::title($key, $report).': '.($values['marking'] ? 'com marcação' : 'sem marcação');
            }
            if (isset($values['description'])) {
                $lines[] = self::title($key, $report).': descrição editada';
            }
        }

        foreach (BaptismListPageBreaks::breaks($report) as $key => $mode) {
            $lines[] = self::title($key, $report).': '.($mode === BaptismListPageBreaks::PAGE ? 'começa numa nova página' : 'começa numa nova coluna');
        }

        if (BaptismListClosingNote::isCustom($report)) {
            $lines[] = 'Texto da coleta única editado';
        }

        return $lines;
    }

    public function reset(BaptismListReport $report, User $user): void
    {
        $before = self::summary($report);
        if ($before === []) {
            return;
        }

        DB::transaction(function () use ($report) {
            $meta = $report->meta ?? [];
            unset($meta['section_layouts'], $meta['grouped_sections'], $meta['section_models'], $meta['page_breaks'], $meta['closing_note'], $meta['section_order']);
            $report->update(['meta' => $meta]);
            BaptismListSectionOrder::forgetRegionalDefault((int) $report->regional_id);
        });

        activity()
            ->performedOn($report)
            ->causedBy($user)
            ->event('pdf_adjustments_reset')
            ->withProperties(['revision' => $report->revision, 'before' => $before])
            ->log('Ajustes do PDF da lista de batismos voltaram ao padrão');
    }

    public static function title(string $key, ?BaptismListReport $report = null): string
    {
        return BaptismListSections::title($key, $report?->items->where('section_key', $key));
    }
}
