<?php

namespace App\Services;

use App\Models\BaptismListReport;
use Illuminate\Validation\ValidationException;

/**
 * Quebra manual antes de uma secção no PDF/Word: nova coluna ou nova página.
 */
class BaptismListPageBreaks
{
    public const AUTO = 'auto';

    public const COLUMN = 'column';

    public const PAGE = 'page';

    public const MODES = [self::AUTO, self::COLUMN, self::PAGE];

    public function set(BaptismListReport $report, string $sectionKey, string $mode): void
    {
        if (! self::accepts($sectionKey) || ! in_array($mode, self::MODES, true)) {
            throw ValidationException::withMessages(['page_break' => 'Quebra de página inválida.']);
        }

        $breaks = self::breaks($report);
        if ($mode === self::AUTO) {
            unset($breaks[$sectionKey]);
        } else {
            $breaks[$sectionKey] = $mode;
        }

        $report->update([
            'meta' => array_merge($report->meta ?? [], ['page_breaks' => $breaks]),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public static function breaks(?BaptismListReport $report): array
    {
        $stored = $report?->meta['page_breaks'] ?? [];
        if (! is_array($stored)) {
            return [];
        }

        return array_filter(
            $stored,
            fn ($mode, $key) => is_string($key)
                && self::accepts($key)
                && in_array($mode, [self::COLUMN, self::PAGE], true),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    public static function accepts(string $sectionKey): bool
    {
        return in_array($sectionKey, self::sectionKeys(), true) || BaptismListSections::isTypeSection($sectionKey);
    }

    /**
     * Secções da listagem; as reuniões regionais partilham uma chave.
     *
     * @return list<string>
     */
    public static function sectionKeys(): array
    {
        return array_values(array_merge(
            array_diff(array_keys(BaptismListReportBuilder::SECTION_ORDER), BaptismListReportBuilder::regionalBlockSectionKeys()),
            [BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY],
        ));
    }
}
