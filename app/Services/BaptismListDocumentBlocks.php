<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\BaptismListReportItem;
use App\Support\SimpleRichText;
use Carbon\Carbon;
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
        foreach (BaptismListSections::sectionKeys($report) as $key) {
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
        return self::displayDate($report)->locale('pt_BR')->translatedFormat('d \\d\\e F \\d\\e Y');
    }

    /**
     * Data impressa na lista. Em revisão: a data da lista ou hoje, se ela já passou.
     * Aprovada: fica fixa na data da lista ou na da aprovação, a que for mais tarde.
     * A issue_date gravada não muda (identifica a lista e as revisões).
     */
    public static function displayDate(BaptismListReport $report): Carbon
    {
        $issue = Carbon::parse($report->issue_date->toDateString());
        if ($report->status === BaptismListReport::STATUS_DRAFT) {
            return $issue->max(BaptismListPastDates::today());
        }

        $approvedAt = $report->meta['publication']['approved_at'] ?? null;
        if (! $approvedAt) {
            return $issue;
        }
        $approvedDay = Carbon::parse(Carbon::parse($approvedAt)->timezone(self::DISPLAY_TIMEZONE)->toDateString());

        return $issue->max($approvedDay);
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
        $narrativeSections = BaptismListReportBuilder::NARRATIVE_MEETING_SECTIONS;
        $introListSections = BaptismListReportBuilder::INTRO_LIST_MEETING_SECTIONS;
        $order = BaptismListSections::sectionKeys($report);
        $regionalName = BaptismListReportBuilder::regionalDisplayName($report->regional?->name);

        $groupedKeys = BaptismListGrouping::sections($report);
        $regionalKey = BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY;
        $regionalGrouped = in_array($regionalKey, $groupedKeys, true);
        $regionalAsTable = BaptismListSectionModels::config($report, $regionalKey)['model'] !== BaptismListSectionModels::TEXT;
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

        $sectionFrom = 0;
        $sectionKey = null;
        $tagSection = static function () use (&$blocks, &$sectionFrom, &$sectionKey): void {
            for ($i = $sectionFrom; $i < count($blocks); $i++) {
                $blocks[$i]['section'] ??= $sectionKey;
            }
        };

        foreach ($order as $key) {
            $items = $sections[$key] ?? collect();
            if ($items->isEmpty()) {
                continue;
            }

            $tagSection();
            $sectionFrom = count($blocks);
            $sectionKey = $key;
            $applyBreak();
            $breakAt = count($blocks);
            $breakMode = in_array($key, $regionalKeys, true)
                ? ($showedRegionalGroup ? null : ($breaks[BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY] ?? null))
                : ($breaks[$key] ?? null);

            if ((in_array($key, $narrativeSections, true) || $key === 'reunioes') && ! $showedRegionalGroup) {
                $groupTitle = 'Reuniões Regionais'.($regionalName ? ' - '.$regionalName : '');
                $blocks[] = [
                    'type' => 'group',
                    'section' => $regionalKey,
                    'title' => $groupTitle,
                    'html' => '<h3 class="group">'.$groupTitle.'</h3>',
                    'weight' => 1,
                ];
                $showedRegionalGroup = true;
            }

            if ($key === 'mocidade') {
                $byMonth = $items->groupBy(fn ($i) => $i->payload['month_label'] ?? '');
                $firstMonth = self::monthFromPayload($items->first()->payload ?? []);
                $first = true;
                if (! in_array($key, $groupedKeys, true)) {
                    array_push($blocks, ...self::singleBlocks($report, $key, 'Reuniões da Mocidade', $items));

                    continue;
                }
                $asText = BaptismListSectionModels::config($report, $key)['model'] === BaptismListSectionModels::TEXT;
                foreach ($byMonth as $monthLabel => $monthItems) {
                    $sectionTitle = 'Reuniões da Mocidade'.($monthLabel ? ' – '.ucfirst((string) $monthLabel) : '');
                    $blocks[] = $asText
                        ? self::textBlock($report, $key, $sectionTitle, $monthItems, false, $first)
                        : self::tableBlock($report, $key, $sectionTitle, $monthItems, $firstMonth, true, $first);
                    $first = false;
                }

                continue;
            }

            $sectionTitle = BaptismListSections::title($key, $items);
            if ($key === 'obra-piedade' && $regionalName) {
                $sectionTitle = 'Reunião de Ensinamentos da Obra da Piedade na Regional '.$regionalName;
            }

            if ($key === 'reunioes' && $regionalAsTable) {
                foreach ($items as $item) {
                    $itemTitle = trim((string) ($item->payload['title'] ?? '')) ?: 'Reunião';
                    $blocks[] = self::tableBlock($report, $key, $itemTitle, collect([$item]), null, $regionalGrouped, configKey: $regionalKey, single: ! $regionalGrouped);
                }

                continue;
            }

            if (in_array($key, $narrativeSections, true) && $regionalAsTable) {
                $firstMonth = self::monthFromPayload($items->first()->payload ?? []);
                $blocks[] = self::tableBlock($report, $key, $sectionTitle, $items, $firstMonth, $regionalGrouped, configKey: $regionalKey, single: ! $regionalGrouped);

                continue;
            }

            if ($key === 'reunioes') {
                foreach ($items as $item) {
                    $p = $item->payload ?? [];
                    $itemTitle = trim((string) ($p['title'] ?? ''));
                    if ($itemTitle === '') {
                        $itemTitle = 'Reunião';
                    }
                    $parts = [];
                    $html = self::headingHtml($itemTitle, ! $regionalGrouped);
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
                        'banner' => $regionalGrouped,
                        'parts' => $parts,
                        'html' => self::unit($html),
                        'weight' => 4,
                    ];
                }

                continue;
            }

            if (BaptismListSections::isList($key) || in_array($key, $introListSections, true)) {
                if (! in_array($key, $groupedKeys, true)) {
                    array_push($blocks, ...self::singleBlocks($report, $key, $sectionTitle, $items));

                    continue;
                }
                $firstMonth = self::monthFromPayload($items->first()->payload ?? []);
                $asText = BaptismListSectionModels::config($report, $key)['model'] === BaptismListSectionModels::TEXT;
                foreach (BaptismListSectionModels::audienceGroups($report, $key, $items) as $index => $group) {
                    $title = $index === 0 ? $sectionTitle : '';
                    $block = $asText
                        ? self::textBlock($report, $key, $title, $group['items'], false)
                        : self::tableBlock($report, $key, $title, $group['items'], $firstMonth, true);
                    if ($index > 0) {
                        $block['banner'] = false;
                        $block['continued'] = true;
                    } else {
                        $block['count'] = $items->count();
                    }
                    $blocks[] = $block;
                }
            } elseif (in_array($key, $narrativeSections, true)) {
                $parts = [];
                $html = self::headingHtml($sectionTitle, ! $regionalGrouped);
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
                    'banner' => $regionalGrouped,
                    'parts' => $parts,
                    'html' => $html,
                    'weight' => 4,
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
        $tagSection();
        $applyBreak();

        return $blocks;
    }

    /**
     * Desagrupado: sem a faixa da secção; cada evento num bloco próprio, com o título completo
     * sublinhado e a descrição dele.
     *
     * @param  Collection<int, BaptismListReportItem>  $items
     * @return list<array<string, mixed>>
     */
    private static function singleBlocks(BaptismListReport $report, string $key, string $sectionTitle, Collection $items): array
    {
        $asText = BaptismListSectionModels::config($report, $key)['model'] === BaptismListSectionModels::TEXT;

        return $items->values()->map(function (BaptismListReportItem $item) use ($report, $key, $sectionTitle, $asText) {
            $title = trim((string) ($item->payload['title'] ?? '')) ?: $sectionTitle;

            return $asText
                ? self::textBlock($report, $key, $title, collect([$item]), true)
                : self::tableBlock($report, $key, $title, collect([$item]), null, false, single: true);
        })->all();
    }

    /**
     * Modelo Texto: sem tabela. Agrupado = título, descrição e uma linha por evento;
     * um evento só = título, linha de data e local e a descrição dele.
     *
     * @param  Collection<int, BaptismListReportItem>  $items
     * @return array<string, mixed>
     */
    private static function textBlock(BaptismListReport $report, string $key, string $title, Collection $items, bool $single, bool $withDescription = true): array
    {
        $config = BaptismListSectionModels::config($report, $key);
        $intro = null;
        if ($withDescription) {
            $intro = ($single ? self::ownDescription((string) ($items->first()->payload['description'] ?? '')) : null)
                ?? BaptismListSectionModels::description($report, $key, $items);
        }
        $introHtml = $intro ? SimpleRichText::toHtml($intro) : '';
        $lines = $items->map(fn (BaptismListReportItem $item) => self::eventLine($item->payload ?? [], $config['marking']))
            ->filter()->values()->all();

        $parts = [];
        $html = self::headingHtml($title, $single);
        if ($single) {
            foreach ($lines as $line) {
                $parts[] = ['kind' => 'plain', 'text' => $line];
                $html .= '<p class="note">'.e($line).'</p>';
            }
            if ($intro) {
                $parts[] = ['kind' => 'html', 'html' => $introHtml];
                $html .= '<div class="note">'.$introHtml.'</div>';
            }
        } else {
            $parts[] = ['kind' => 'list', 'lead' => (string) $intro, 'lead_html' => $introHtml, 'items' => $lines];
            $html .= ($intro ? '<div class="note">'.$introHtml.'</div>' : '')
                .'<ul class="slots">'.implode('', array_map(fn ($l) => '<li>'.e($l).'</li>', $lines)).'</ul>';
        }

        return [
            'type' => 'narrative',
            'section' => $key,
            'title' => $title,
            'banner' => ! $single,
            'parts' => $parts,
            'html' => self::unit($html),
            'weight' => max(2, count($lines) + ($intro ? 2 : 1)),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function eventLine(array $payload, bool $marking): string
    {
        $when = trim(implode(' ', array_filter([
            (string) ($payload['date'] ?? ''),
            ($payload['weekday'] ?? '') !== '' ? '('.$payload['weekday'].')' : '',
            ($payload['time'] ?? '') !== '' ? 'às '.$payload['time'] : '',
        ])));
        $attendant = trim((string) ($payload['attendant'] ?? ''));

        return implode(' — ', array_filter([
            $when,
            trim((string) ($payload['location_label'] ?? '')).(! empty($payload['has_libras']) ? ' (com Libras)' : ''),
            $marking && $attendant !== '' && ! str_starts_with($attendant, '—') ? $attendant : '',
        ], fn ($v) => $v !== ''));
    }

    /**
     * Secção em tabela conforme o modelo escolhido: com ou sem linha de descrição e coluna de marcação.
     *
     * @param  Collection<int, BaptismListReportItem>  $items
     * @return array<string, mixed>
     */
    private static function tableBlock(
        BaptismListReport $report,
        string $key,
        string $title,
        Collection $items,
        ?int $firstMonth,
        bool $grouped,
        bool $withDescription = true,
        ?string $configKey = null,
        bool $single = false,
    ): array {
        $config = BaptismListSectionModels::config($report, $configKey ?? $key);
        $withIntro = $config['model'] === BaptismListSectionModels::TABLE_DESCRIPTION && $withDescription;
        $intro = null;
        if ($withIntro && $single) {
            $intro = self::ownDescription((string) ($items->first()->payload['description'] ?? ''));
        }
        if ($withIntro && $intro === null) {
            $intro = BaptismListSectionModels::description($report, $key, $items);
        }
        if ($intro === null && $configKey !== null && $config['model'] === BaptismListSectionModels::TABLE_DESCRIPTION) {
            $intro = self::ownDescription((string) ($items->first()->payload['description'] ?? ''));
        }
        $introHtml = $intro ? SimpleRichText::toHtml($intro) : '';
        $rows = self::tableRows($items, $firstMonth, $config['marking'], $grouped);
        $note = ($key === 'ensaios' && $items->contains(fn ($i) => ! empty($i->payload['has_libras'])))
            ? 'Com tradução simultânea em Libras (Língua Brasileira de Sinais)'
            : null;

        $html = self::headingHtml($title, $single);
        if ($intro) {
            $html .= '<div class="intro">'.$introHtml.'</div>';
        }
        $html .= '<table class="list">'.implode('', array_column($rows, 'html')).'</table>';
        if ($note) {
            $html .= '<p class="note">'.e($note).'</p>';
        }

        $isIntro = $config['model'] === BaptismListSectionModels::TABLE_DESCRIPTION;

        return [
            'type' => $isIntro ? 'intro_list' : 'list',
            'section' => $key,
            'title' => $title,
            'banner' => ! $single,
            'intro' => $intro,
            'intro_html' => $introHtml,
            'marking' => $config['marking'],
            'rows' => $rows,
            'note' => $note,
            'html' => $html,
            'weight' => $isIntro ? max(3, $items->count() + 2) : max(2, $items->count()),
        ];
    }

    /**
     * Desagrupado: título do evento em negrito e sublinhado, sem a faixa da secção.
     */
    private static function headingHtml(string $title, bool $single): string
    {
        if ($title === '') {
            return '';
        }
        if ($single) {
            return '<p class="meeting-title">'.e($title).'</p>';
        }

        return '<h2 class="section">'.e($title).'</h2>';
    }

    private static function ownDescription(string $text): ?string
    {
        $text = trim($text);
        if ($text === '') {
            return null;
        }
        $plain = trim(html_entity_decode(strip_tags(SimpleRichText::toHtml($text))));

        return $plain === '' ? null : $text;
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
    private static function tableRows(iterable $items, ?int $firstMonth, bool $marking, bool $grouped = false): array
    {
        $wide = ! $marking;
        $rows = [];
        foreach ($items as $item) {
            $p = $item->payload ?? [];
            $month = self::monthFromPayload($p);
            $rows[] = [
                'date' => (string) ($p['date'] ?? ''),
                'weekday' => (string) ($p['weekday'] ?? ''),
                'time' => (string) ($p['time'] ?? ''),
                'location' => (string) ($p['location_label'] ?? $p['title'] ?? ''),
                'attendant' => $marking ? (string) ($p['attendant'] ?? '') : '',
                'libras' => ! empty($p['has_libras']),
                'alt' => (bool) ($firstMonth && $month && $month !== $firstMonth),
                'wide' => $wide,
                'span' => 1,
                'merged' => false,
                'time_span' => 1,
                'time_merged' => false,
            ];
        }

        // Modelo agrupado: a mesma data mescla data e dia; o horário só mescla se também for igual (rowspan / vMerge no Word).
        if ($grouped) {
            $lead = null;
            $timeLead = null;
            foreach ($rows as $index => $row) {
                $sameDate = $lead !== null
                    && $row['date'] !== ''
                    && [$row['date'], $row['weekday']] === [$rows[$lead]['date'], $rows[$lead]['weekday']];
                if (! $sameDate) {
                    $lead = $index;
                    $timeLead = $index;

                    continue;
                }
                $rows[$index]['merged'] = true;
                $rows[$index]['alt'] = $rows[$lead]['alt'];
                $rows[$lead]['span']++;
                if ($row['time'] === $rows[$timeLead]['time']) {
                    $rows[$index]['time_merged'] = true;
                    $rows[$timeLead]['time_span']++;
                } else {
                    $timeLead = $index;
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
                    .'<td class="day"'.$span.'>'.e($row['weekday']).'</td>';
            }
            if (! $row['time_merged']) {
                $timeSpan = $row['time_span'] > 1 ? ' rowspan="'.$row['time_span'].'"' : '';
                $html .= '<td class="time"'.$timeSpan.'>'.e($row['time']).'</td>';
            }
            $html .= '<td class="'.$locClass.'">'.BaptismListReportBuilder::pdfLocationHtml($row['location'], ! $wide)
                .($wide && $row['libras'] ? ' '.self::librasMarkerHtml() : '').'</td>';
            if (! $wide) {
                $html .= '<td class="lib">'.($row['libras'] ? self::librasMarkerHtml() : '').'</td>'
                    .'<td class="att">'.e($row['attendant']).'</td>';
            }
            $rows[$index]['html'] = $html.'</tr>';
        }

        return $rows;
    }
}
