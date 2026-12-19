<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\User;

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

        foreach (BaptismListGrouping::layouts($report) as $key => $mode) {
            $default = in_array($key, BaptismListGrouping::DEFAULT_GROUPED, true)
                ? BaptismListGrouping::GROUPED
                : BaptismListGrouping::STANDARD;
            if ($mode !== $default) {
                $lines[] = self::title($key).': '.($mode === BaptismListGrouping::GROUPED ? 'agrupado' : 'desagrupado');
            }
        }

        foreach (BaptismListSectionModels::overrides($report) as $key => $values) {
            if (isset($values['model'])) {
                $lines[] = self::title($key).': '.BaptismListSectionModels::label($values['model']);
            }
            if (isset($values['marking'])) {
                $lines[] = self::title($key).': '.($values['marking'] ? 'com marcação' : 'sem marcação');
            }
            if (isset($values['description'])) {
                $lines[] = self::title($key).': descrição editada';
            }
        }

        foreach (BaptismListPageBreaks::breaks($report) as $key => $mode) {
            $lines[] = self::title($key).': '.($mode === BaptismListPageBreaks::PAGE ? 'começa numa nova página' : 'começa numa nova coluna');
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

        $meta = $report->meta ?? [];
        unset($meta['section_layouts'], $meta['grouped_sections'], $meta['section_models'], $meta['page_breaks'], $meta['closing_note']);
        $report->update(['meta' => $meta]);

        activity()
            ->performedOn($report)
            ->causedBy($user)
            ->event('pdf_adjustments_reset')
            ->withProperties(['revision' => $report->revision, 'before' => $before])
            ->log('Ajustes do PDF da lista de batismos voltaram ao padrão');
    }

    public static function title(string $key): string
    {
        if ($key === BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY) {
            return 'Reuniões Regionais';
        }

        return BaptismListReportBuilder::SECTION_TITLES[$key] ?? $key;
    }
}
