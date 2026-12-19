<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\BaptismListReportItem;
use App\Support\SimpleRichText;
use Illuminate\Support\Collection;

class BaptismListDocumentBlocks
{
    /** Com coleta especial na lista. */
    public const CLOSING_NOTE = 'Nas demais datas permanece a coleta única para atendimento da Obra da Piedade, Viagens, Manutenção e Construções.';

    /** Sem coleta especial na lista. */
    public const CLOSING_NOTE_SINGLE_COLLECTION = 'Permanece a coleta única para atendimento da Obra da Piedade, Viagens, Manutenção e Construções.';

    /**
     * Secções visíveis na ordem do boletim (PDF e Word).
     *
     * @return array<string, Collection<int, BaptismListReportItem>>
     */
    public static function orderedSections(BaptismListReport $report): array
    {
        $report->loadMissing(['items', 'regional']);

        $sections = $report->items
            ->where('is_visible', true)
            ->groupBy('section_key')
            ->all();

        $ordered = [];
        foreach (array_keys(BaptismListReportBuilder::SECTION_ORDER) as $key) {
            if (isset($sections[$key])) {
                $ordered[$key] = $sections[$key];
            }
        }
        foreach ($sections as $key => $items) {
            if (! isset($ordered[$key])) {
                $ordered[$key] = $items;
            }
        }

        return $ordered;
    }

    public const DISPLAY_TIMEZONE = 'America/Sao_Paulo';

    public static function versionLabel(BaptismListReport $report): string
    {
        $revisionCode = 'R'.sprintf('%02d', (int) $report->revision);

        return match ($report->status) {
            BaptismListReport::STATUS_READY => 'Versão validada '.$revisionCode,
            BaptismListReport::STATUS_ARCHIVED => 'Versão validada '.$revisionCode.' (arquivada)',
            default => 'Versão '.$revisionCode.' (em confirmação)',
        };
    }

    public static function generatedLabel(BaptismListReport $report): string
    {
        $generatedAt = $report->generated_at ?? $report->edition_at;

        return ($generatedAt ?? now())->timezone(self::DISPLAY_TIMEZONE)->format('d/m/Y H:i');
    }

    public static function issueDateLabel(BaptismListReport $report): string
    {
        return $report->issue_date->locale('pt_BR')->translatedFormat('d \\d\\e F \\d\\e Y');
    }

    public static function librasIconPath(): string
    {
        return public_path('images/libras.png');
    }

    /**
     * Marcador do modelo REA: ícone das mãos na célula colada à direita do local.
     */
    public static function librasMarkerHtml(): string
    {
        static $html = null;
        if ($html !== null) {
            return $html;
        }

        $path = self::librasIconPath();
        if (! is_file($path)) {
            return $html = '<em>L</em>';
        }

        $uri = 'data:image/png;base64,'.base64_encode((string) file_get_contents($path));
        $size = BaptismListDocumentLayout::LIBRAS_ICON_PT;

        return $html = '<img src="'.$uri.'" alt="Libras" style="width: '.$size.'pt; height: '.$size.'pt; vertical-align: middle;">';
    }

    /**
     * Blocos do boletim. O HTML é o mesmo que o PDF pagina em colunas.
     *
     * @param  array<string, Collection<int, BaptismListReportItem>>  $sections
     * @return list<array<string, mixed>>
     */
    public static function build(BaptismListReport $report, array $sections): array
    {
        $titles = BaptismListReportBuilder::SECTION_TITLES;
        $listSections = BaptismListReportBuilder::LIST_SECTIONS;
        $narrativeSections = BaptismListReportBuilder::NARRATIVE_MEETING_SECTIONS;
        $introListSections = BaptismListReportBuilder::INTRO_LIST_MEETING_SECTIONS;
        $order = array_keys(BaptismListReportBuilder::SECTION_ORDER);
        $regionalName = BaptismListReportBuilder::regionalDisplayName($report->regional?->name);

        $groupedKeys = BaptismListGrouping::sections($report);
        $regionalGrouped = in_array(BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY, $groupedKeys, true);
        $blocks = [];
        $showedRegionalGroup = false;
        $breaks = BaptismListPageBreaks::breaks($report);
        $regionalKeys = BaptismListReportBuilder::regionalBlockSectionKeys();
        $breakAt = null;
        $breakMode = null;
        $applyBreak = static function () use (&$blocks, &$breakAt, &$breakMode): void {
            if ($breakMode !== null && isset($blocks[$breakAt])) {
                $blocks[$breakAt]['break_before'] = $breakMode;
            }
            $breakAt = null;
            $breakMode = null;
        };

        foreach ($order as $key) {
            $items = $sections[$key] ?? collect();
            if ($items->isEmpty()) {
                continue;
            }

            $applyBreak();
            $breakAt = count($blocks);
            $breakMode = in_array($key, $regionalKeys, true)
                ? ($showedRegionalGroup ? null : ($breaks[BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY] ?? null))
                : ($breaks[$key] ?? null);

            if ((in_array($key, $narrativeSections, true) || $key === 'reunioes') && ! $showedRegionalGroup) {
                $groupTitle = 'Reuniões Regionais'.($regionalName ? ' - '.$regionalName : '');
                $blocks[] = [
                    'type' => 'group',
                    'title' => $groupTitle,
                    'html' => '<h3 class="group">'.$groupTitle.'</h3>',
                    'weight' => 1,
                ];
                $showedRegionalGroup = true;
            }

            if ($key === 'mocidade') {
                $byMonth = $items->groupBy(fn ($i) => $i->payload['month_label'] ?? '');
                $firstMonth = self::monthFromPayload($items->first()->payload ?? []);
                foreach ($byMonth as $monthLabel => $monthItems) {
                    $sectionTitle = 'Reuniões da Mocidade'.($monthLabel ? ' – '.ucfirst((string) $monthLabel) : '');
                    $rows = self::tableRows($monthItems, $firstMonth, false, in_array($key, $groupedKeys, true));
                    $blocks[] = [
                        'type' => 'list',
                        'section' => $key,
                        'title' => $sectionTitle,
                        'rows' => $rows,
                        'note' => null,
                        'html' => '<h2 class="section">'.e($sectionTitle).'</h2><table class="list">'.implode('', array_column($rows, 'html')).'</table>',
                        'weight' => max(2, $monthItems->count()),
                    ];
                }

                continue;
            }

            $sectionTitle = $titles[$key] ?? $key;
            if ($key === 'obra-piedade' && $regionalName) {
                $sectionTitle = 'Reunião de Ensinamentos da Obra da Piedade na Regional '.$regionalName;
            }

            if ($key === 'reunioes') {
                foreach ($items as $item) {
                    $p = $item->payload ?? [];
                    $itemTitle = trim((string) ($p['title'] ?? ''));
                    if ($itemTitle === '') {
                        $itemTitle = 'Reunião';
                    }
                    $parts = [];
                    $html = $regionalGrouped
                        ? '<p class="meeting-title">'.e($itemTitle).'</p>'
                        : '<h2 class="section">'.e($itemTitle).'</h2>';
                    $text = trim((string) ($p['description'] ?? ''));
                    if ($text !== '') {
                        if (SimpleRichText::containsMarkup($text)) {
                            $parts[] = ['kind' => 'html', 'html' => SimpleRichText::toHtml($text)];
                            $html .= '<div class="note">'.SimpleRichText::toHtml($text).'</div>';
                        } else {
                            $parts[] = ['kind' => 'plain', 'text' => $text];
                            $html .= '<p class="note">'.e($text).'</p>';
                        }
                    }
                    $blocks[] = [
                        'type' => 'narrative',
                        'title' => $itemTitle,
                        'banner' => ! $regionalGrouped,
                        'parts' => $parts,
                        'html' => self::unit($html),
                        'weight' => 4,
                    ];
                }

                continue;
            }

            if (in_array($key, $listSections, true)) {
                $firstMonth = self::monthFromPayload($items->first()->payload ?? []);
                $rows = self::tableRows($items, $firstMonth, false, in_array($key, $groupedKeys, true));
                $note = ($key === 'ensaios' && $items->contains(fn ($i) => ! empty($i->payload['has_libras'])))
                    ? 'Com tradução simultânea em Libras (Língua Brasileira de Sinais)'
                    : null;
                $html = '<h2 class="section">'.e($sectionTitle).'</h2><table class="list">'.implode('', array_column($rows, 'html')).'</table>';
                if ($note) {
                    $html .= '<p class="note">'.e($note).'</p>';
                }
                $blocks[] = [
                    'type' => 'list',
                    'section' => $key,
                    'title' => $sectionTitle,
                    'rows' => $rows,
                    'note' => $note,
                    'html' => $html,
                    'weight' => max(2, $items->count()),
                ];
            } elseif (in_array($key, $narrativeSections, true)) {
                $parts = [];
                $html = $regionalGrouped
                    ? '<p class="meeting-title">'.e($sectionTitle).'</p>'
                    : '<h2 class="section">'.e($sectionTitle).'</h2>';
                foreach ($items as $item) {
                    $p = $item->payload ?? [];
                    $text = trim((string) ($p['description'] ?? ''));
                    if ($text === '') {
                        continue;
                    }
                    if (SimpleRichText::containsMarkup($text)) {
                        $parts[] = ['kind' => 'html', 'html' => SimpleRichText::toHtml($text)];
                        $itemHtml = '<div class="note">'.SimpleRichText::toHtml($text).'</div>';
                    } elseif (str_contains($text, "\n•") || str_contains($text, "\n-")) {
                        $lines = preg_split("/\n+/", $text) ?: [];
                        $lead = (string) array_shift($lines);
                        $bullets = [];
                        $itemHtml = '<p class="note">'.e($lead).'</p><ul class="slots">';
                        foreach ($lines as $line) {
                            $line = ltrim($line, "•-\t ");
                            if ($line === '') {
                                continue;
                            }
                            $bullets[] = $line;
                            $itemHtml .= '<li>'.e($line).'</li>';
                        }
                        $itemHtml .= '</ul>';
                        $parts[] = ['kind' => 'list', 'lead' => $lead, 'items' => $bullets];
                    } else {
                        $parts[] = ['kind' => 'plain', 'text' => $text];
                        $itemHtml = '<p class="note">'.e($text).'</p>';
                    }
                    $html .= self::unit($itemHtml);
                }
                $blocks[] = [
                    'type' => 'narrative',
                    'title' => $sectionTitle,
                    'banner' => ! $regionalGrouped,
                    'parts' => $parts,
                    'html' => $html,
                    'weight' => 4,
                ];
            } elseif (in_array($key, $introListSections, true)) {
                $intro = collect($items)->map(fn ($i) => $i->payload['audience_intro'] ?? null)->filter()->first()
                    ?? BaptismListReportBuilder::DEFAULT_AUDIENCE_INTROS[$key]
                    ?? null;
                $firstMonth = self::monthFromPayload($items->first()->payload ?? []);
                $rows = self::tableRows($items, $firstMonth, true, in_array($key, $groupedKeys, true));
                $html = '<h2 class="section">'.e($sectionTitle).'</h2>';
                if ($intro) {
                    $html .= '<p class="intro">'.e($intro).'</p>';
                }
                $html .= '<table class="list">'.implode('', array_column($rows, 'html')).'</table>';
                $blocks[] = [
                    'type' => 'intro_list',
                    'section' => $key,
                    'title' => $sectionTitle,
                    'intro' => $intro,
                    'rows' => $rows,
                    'html' => $html,
                    'weight' => max(3, $items->count() + 2),
                ];
            } else {
                $textItems = [];
                $html = '';
                foreach ($items as $item) {
                    $p = $item->payload ?? [];
                    $title = trim((string) ($p['title'] ?? ''));
                    $body = trim((string) ($p['body'] ?? $p['description'] ?? ''));
                    $mode = ! empty($p['mode']) ? (string) $p['mode'] : '';
                    $collectionOn = ! empty($p['collection_on']) ? (string) $p['collection_on'] : '';
                    if ($title === '' && $body === '') {
                        continue;
                    }
                    $textItems[] = [
                        'title' => $title,
                        'mode' => $mode,
                        'collection_on' => $collectionOn,
                        'body' => $body,
                        'body_html' => $body !== '' && SimpleRichText::containsMarkup($body),
                    ];
                    $itemHtml = '';
                    if ($title !== '') {
                        $itemHtml .= '<p class="note-title">'.e($title).'</p>';
                    }
                    if ($body !== '') {
                        $itemHtml .= '<p class="note">';
                        if ($mode !== '') {
                            $itemHtml .= '('.e($mode).') ';
                        }
                        if ($collectionOn !== '') {
                            $itemHtml .= e($collectionOn).' — ';
                        }
                        $itemHtml .= ($textItems[array_key_last($textItems)]['body_html']
                            ? SimpleRichText::toHtml($body)
                            : e($body)).'</p>';
                    }
                    $html .= self::unit($itemHtml);
                }
                if ($html !== '') {
                    $blocks[] = [
                        'type' => 'text',
                        'title' => $sectionTitle,
                        'items' => $textItems,
                        'html' => $html,
                        'weight' => max(3, $items->count() * 2),
                    ];
                }
            }
        }
        $applyBreak();

        return $blocks;
    }

    /**
     * Um evento ou aviso: o PDF move a unidade inteira, nunca a parte ao meio.
     */
    private static function unit(string $html): string
    {
        return '<div class="unit">'.$html.'</div>';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function monthFromPayload(array $payload): ?int
    {
        $date = (string) ($payload['date'] ?? '');
        if (preg_match('#^\d{1,2}/(\d{1,2})#', $date, $m)) {
            return (int) $m[1];
        }

        return null;
    }

    /**
     * @param  iterable<int, BaptismListReportItem>  $items
     * @return list<array<string, mixed>>
     */
    private static function tableRows(iterable $items, ?int $firstMonth, bool $wide, bool $grouped = false): array
    {
        $rows = [];
        foreach ($items as $item) {
            $p = $item->payload ?? [];
            $month = self::monthFromPayload($p);
            $rows[] = [
                'date' => (string) ($p['date'] ?? ''),
                'weekday' => (string) ($p['weekday'] ?? ''),
                'time' => (string) ($p['time'] ?? ''),
                'location' => (string) ($p['location_label'] ?? $p['title'] ?? ''),
                'attendant' => (string) ($p['attendant'] ?? ''),
                'libras' => ! empty($p['has_libras']),
                'alt' => (bool) ($firstMonth && $month && $month !== $firstMonth),
                'wide' => $wide,
                'span' => 1,
                'merged' => false,
            ];
        }

        // Modelo agrupado: a mesma data, dia e horário ficam numa célula só (rowspan / vMerge no Word).
        if ($grouped) {
            $lead = null;
            foreach ($rows as $index => $row) {
                $same = $lead !== null
                    && $row['date'] !== ''
                    && [$row['date'], $row['weekday'], $row['time']] === [$rows[$lead]['date'], $rows[$lead]['weekday'], $rows[$lead]['time']];
                if ($same) {
                    $rows[$index]['merged'] = true;
                    $rows[$index]['alt'] = $rows[$lead]['alt'];
                    $rows[$lead]['span']++;
                } else {
                    $lead = $index;
                }
            }
        }

        $locClass = $wide ? 'loc-wide' : 'loc';
        foreach ($rows as $index => $row) {
            $classes = trim(($row['alt'] ? 'alt' : '').($row['merged'] ? ' cont' : ''));
            $html = '<tr'.($classes !== '' ? ' class="'.$classes.'"' : '').'>';
            if (! $row['merged']) {
                $span = $row['span'] > 1 ? ' rowspan="'.$row['span'].'"' : '';
                $html .= '<td class="date"'.$span.'>'.e($row['date']).'</td>'
                    .'<td class="day"'.$span.'>'.e($row['weekday']).'</td>'
                    .'<td class="time"'.$span.'>'.e($row['time']).'</td>';
            }
            $html .= '<td class="'.$locClass.'">'.BaptismListReportBuilder::pdfLocationHtml($row['location']).'</td>';
            if (! $wide) {
                $html .= '<td class="lib">'.($row['libras'] ? self::librasMarkerHtml() : '').'</td>'
                    .'<td class="att">'.e($row['attendant']).'</td>';
            }
            $rows[$index]['html'] = $html.'</tr>';
        }

        return $rows;
    }
}
