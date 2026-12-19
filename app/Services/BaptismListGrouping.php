<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Modelo de cada secção no boletim (PDF e Word) quando há vários eventos do mesmo tipo.
 * Agrupado: faixa da secção, uma descrição e os eventos juntos (mesma data, dia e horário numa
 * célula só); nas reuniões regionais, cada tipo de reunião na sua faixa.
 * Desagrupado: sem a faixa da secção; cada evento com o título completo sublinhado em negrito,
 * a sua descrição e a sua linha; nas reuniões regionais, o mesmo sob a faixa Reuniões Regionais.
 */
class BaptismListGrouping
{
    public const STANDARD = 'padrao';

    public const GROUPED = 'agrupado';

    public const MODES = [self::STANDARD, self::GROUPED];

    /** Secções que o boletim já costuma trazer agrupadas. */
    public const DEFAULT_GROUPED = [
        'batismos', 'mocidade', 'jovens12', 'ensaios', 'santa-ceia', 'rco',
    ];

    public function set(BaptismListReport $report, string $sectionKey, string $mode, User $user): void
    {
        if (! self::accepts($sectionKey) || ! in_array($mode, self::MODES, true)) {
            throw ValidationException::withMessages(['layout' => 'Modelo de secção inválido.']);
        }

        if (self::mode($report, $sectionKey) === $mode) {
            return;
        }

        $layouts = self::layouts($report);
        $layouts[$sectionKey] = $mode;
        $meta = $report->meta ?? [];
        unset($meta['grouped_sections']);
        $meta['section_layouts'] = $layouts;
        $report->update(['meta' => $meta]);

        activity()
            ->performedOn($report)
            ->causedBy($user)
            ->event('layout_updated')
            ->withProperties(['revision' => $report->revision, 'section' => $sectionKey, 'mode' => $mode])
            ->log('Modelo de secção alterado na lista de batismos');
    }

    /**
     * Escolhas guardadas na lista (sem os padrões).
     *
     * @return array<string, string>
     */
    public static function layouts(?BaptismListReport $report): array
    {
        $meta = $report?->meta ?? [];
        $layouts = [];

        $legacy = $meta['grouped_sections'] ?? [];
        if (is_array($legacy)) {
            foreach ($legacy as $key) {
                if (is_string($key)) {
                    $layouts[$key] = self::GROUPED;
                }
            }
        }

        $stored = $meta['section_layouts'] ?? [];
        if (is_array($stored)) {
            foreach ($stored as $key => $mode) {
                if (is_string($key) && in_array($mode, self::MODES, true)) {
                    $layouts[$key] = $mode;
                }
            }
        }

        return array_filter($layouts, fn (string $key) => self::accepts($key), ARRAY_FILTER_USE_KEY);
    }

    public static function mode(?BaptismListReport $report, string $sectionKey): string
    {
        return self::layouts($report)[$sectionKey] ?? self::defaultMode($sectionKey);
    }

    public static function defaultMode(string $sectionKey): string
    {
        return in_array($sectionKey, self::DEFAULT_GROUPED, true) || BaptismListSections::isTypeSection($sectionKey)
            ? self::GROUPED
            : self::STANDARD;
    }

    public static function accepts(string $sectionKey): bool
    {
        return in_array($sectionKey, self::sectionKeys(), true) || BaptismListSections::isTypeSection($sectionKey);
    }

    public static function grouped(?BaptismListReport $report, string $sectionKey): bool
    {
        return self::mode($report, $sectionKey) === self::GROUPED;
    }

    /**
     * Secções agrupadas nesta lista, já com os padrões.
     *
     * @return list<string>
     */
    public static function sections(?BaptismListReport $report): array
    {
        return array_values(array_filter(self::sectionKeys($report), fn (string $key) => self::grouped($report, $key)));
    }

    /**
     * Secções com tabela de datas, mais o bloco das reuniões regionais e as secções por tipo da lista.
     *
     * @return list<string>
     */
    public static function sectionKeys(?BaptismListReport $report = null): array
    {
        return array_values(array_merge(
            BaptismListReportBuilder::LIST_SECTIONS,
            BaptismListReportBuilder::INTRO_LIST_MEETING_SECTIONS,
            [BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY],
            BaptismListSections::typeKeys($report),
        ));
    }
}
