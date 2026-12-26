<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Support\SimpleRichText;
use DOMDocument;
use DOMElement;
use DOMNode;
use PhpOffice\PhpWord\Element\AbstractContainer;
use PhpOffice\PhpWord\Element\Footer;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\TblWidth;
use PhpOffice\PhpWord\Style\Language;
use PhpOffice\PhpWord\Style\Table;
use ZipArchive;

class BaptismListDocxExporter
{
    private const COLUMN_BREAK_MARKER = '@@BL_COLUMN_BREAK@@';

    private int $columnWidth;

    public function __construct()
    {
        $page = (int) Converter::cmToTwip(BaptismListDocumentLayout::PAGE_WIDTH_CM);
        $side = (int) Converter::cmToTwip(BaptismListDocumentLayout::MARGIN_SIDE_CM);
        $gap = (int) Converter::cmToTwip(BaptismListDocumentLayout::COLUMN_GAP_CM);
        $this->columnWidth = (int) floor(($page - (2 * $side) - $gap) / 2);
    }

    /**
     * @param  array<string, mixed>  $sections
     */
    public function binary(BaptismListReport $report, array $sections): string
    {
        $writer = IOFactory::createWriter($this->document($report, $sections), 'Word2007');
        ob_start();
        $writer->save('php://output');

        return $this->withColumnBreaks((string) ob_get_clean());
    }

    /**
     * O PhpWord não escreve quebra de coluna: o marcador vira w:br type="column" no XML final.
     */
    private function withColumnBreaks(string $binary): string
    {
        if (! str_contains($binary, 'word/document.xml')) {
            return $binary;
        }

        $path = tempnam(sys_get_temp_dir(), 'bl-docx');
        file_put_contents($path, $binary);
        try {
            $zip = new ZipArchive;
            if ($zip->open($path) !== true) {
                return $binary;
            }
            $xml = (string) $zip->getFromName('word/document.xml');
            if (! str_contains($xml, self::COLUMN_BREAK_MARKER)) {
                $zip->close();

                return $binary;
            }
            $xml = (string) preg_replace(
                '#<w:t(?:\s[^>]*)?>'.self::COLUMN_BREAK_MARKER.'</w:t>#',
                '<w:br w:type="column"/>',
                $xml
            );
            $zip->addFromString('word/document.xml', $xml);
            $zip->close();

            return (string) file_get_contents($path);
        } finally {
            @unlink($path);
        }
    }

    /**
     * @param  array<string, mixed>  $sections
     */
    public function document(BaptismListReport $report, array $sections): PhpWord
    {
        $phpWord = new PhpWord;
        $phpWord->setDefaultFontName(BaptismListDocumentLayout::FONT);
        $phpWord->setDefaultFontSize(BaptismListDocumentLayout::BODY_PT);
        $phpWord->setDefaultParagraphStyle($this->paragraph());
        $phpWord->getSettings()->setThemeFontLang(new Language('pt-BR'));

        $page = [
            'pageSizeW' => Converter::cmToTwip(BaptismListDocumentLayout::PAGE_WIDTH_CM),
            'pageSizeH' => Converter::cmToTwip(BaptismListDocumentLayout::PAGE_HEIGHT_CM),
            'marginTop' => Converter::cmToTwip(BaptismListDocumentLayout::MARGIN_TOP_CM),
            'marginBottom' => Converter::cmToTwip(BaptismListDocumentLayout::MARGIN_BOTTOM_CM),
            'marginLeft' => Converter::cmToTwip(BaptismListDocumentLayout::MARGIN_SIDE_CM),
            'marginRight' => Converter::cmToTwip(BaptismListDocumentLayout::MARGIN_SIDE_CM),
            'marginHeader' => Converter::cmToTwip(BaptismListDocumentLayout::MARGIN_HEADER_CM),
            'marginFooter' => Converter::cmToTwip(BaptismListDocumentLayout::MARGIN_FOOTER_CM),
        ];

        $body = $phpWord->addSection($page + [
            'colsNum' => 2,
            'colsSpace' => Converter::cmToTwip(BaptismListDocumentLayout::COLUMN_GAP_CM),
        ]);
        $this->addContinuationHeader($body, $report);
        $this->addFooter($body, $report);
        $this->addMasthead($body, $report);

        foreach (BaptismListDocumentBlocks::build($report, $sections) as $block) {
            $breakBefore = $block['break_before'] ?? null;
            if ($breakBefore === BaptismListPageBreaks::PAGE) {
                $body->addPageBreak();
            } elseif ($breakBefore === BaptismListPageBreaks::COLUMN) {
                $body->addText(self::COLUMN_BREAK_MARKER, ['size' => 1], $this->paragraph());
            }
            $this->addBlock($body, $block);
        }

        $body->addText(
            htmlspecialchars(BaptismListClosingNote::text($report), ENT_XML1 | ENT_QUOTES, 'UTF-8'),
            $this->font(),
            $this->paragraph(['alignment' => 'both', 'spaceBefore' => 80])
        );

        return $phpWord;
    }

    private function addMasthead(Section $section, BaptismListReport $report): void
    {
        $isDraft = ($report->status ?? null) === BaptismListReport::STATUS_DRAFT;
        if ($isDraft) {
            $section->addText(
                'PROVISÓRIA - EM CONFIRMAÇÃO',
                $this->font(BaptismListDocumentLayout::BODY_PT, true, '006600'),
                $this->paragraph(['alignment' => 'center', 'spaceAfter' => 40])
            );
        }

        $section->addText(
            'Congregação Cristã no Brasil',
            $this->font(BaptismListDocumentLayout::TITLE_PT, true),
            $this->paragraph(['alignment' => 'center'])
        );
        $regional = trim((string) ($report->regional?->name ?? ''));
        if ($regional !== '') {
            $section->addText($regional, $this->font(BaptismListDocumentLayout::SUB_PT, true), $this->paragraph(['alignment' => 'center']));
        }
        $section->addText(
            'Lista de Batismos e Diversos – '.BaptismListDocumentBlocks::issueDateLabel($report),
            $this->font(BaptismListDocumentLayout::SUB_PT, true),
            $this->paragraph(['alignment' => 'center', 'spaceAfter' => 40])
        );
    }

    private function addContinuationHeader(Section $section, BaptismListReport $report): void
    {
        $regional = trim((string) ($report->regional?->name ?? ''));
        $section->addHeader(Footer::FIRST);
        $section->addHeader()->addText(
            'Lista de Batismos e Diversos – '.$regional.' – continua',
            $this->font(BaptismListDocumentLayout::META_PT, true),
            $this->paragraph(['alignment' => 'center', 'spaceAfter' => 60])
        );
    }

    /**
     * A primeira página tem cabeçalho próprio (sem "continua"); com isso o Word também passa a usar
     * um rodapé próprio na primeira página, que precisa do mesmo conteúdo.
     */
    private function addFooter(Section $section, BaptismListReport $report): void
    {
        foreach ([Footer::FIRST, Footer::AUTO] as $type) {
            $this->writeFooter($section->addFooter($type), $report);
        }
    }

    private function writeFooter(Footer $footer, BaptismListReport $report): void
    {
        $usable = (int) Converter::cmToTwip(BaptismListDocumentLayout::PAGE_WIDTH_CM)
            - (2 * (int) Converter::cmToTwip(BaptismListDocumentLayout::MARGIN_SIDE_CM));
        $left = (int) round($usable * 0.50);
        $mid = (int) round($usable * 0.22);
        $right = $usable - $left - $mid;
        $font = $this->font(BaptismListDocumentLayout::META_PT);
        $table = $footer->addTable([
            'layout' => Table::LAYOUT_FIXED,
            'width' => $usable,
            'unit' => TblWidth::TWIP,
            'borderTopSize' => 4,
            'borderTopColor' => '000000',
        ]);
        $table->addRow();
        $table->addCell($left)->addText(
            'Gerado em '.BaptismListDocumentBlocks::generatedLabel($report).' · '.BaptismListDocumentBlocks::versionLabel($report),
            $font,
            $this->paragraph()
        );
        $table->addCell($mid)->addPreserveText(
            'Pág. {PAGE}',
            $font,
            $this->paragraph(['alignment' => 'center'])
        );
        $table->addCell($right)->addText(
            'Vide o verso.',
            $font,
            $this->paragraph(['alignment' => 'right'])
        );
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function addBlock(Section $section, array $block): void
    {
        $type = $block['type'] ?? '';
        if (in_array($type, ['group', 'list', 'narrative', 'intro_list'], true) && ($block['banner'] ?? true)) {
            $this->addBanner($section, (string) ($block['title'] ?? ''));
        } elseif (in_array($type, ['list', 'narrative', 'intro_list'], true) && (string) ($block['title'] ?? '') !== '') {
            $section->addText(
                htmlspecialchars((string) ($block['title'] ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8'),
                $this->font(BaptismListDocumentLayout::BODY_PT, true, null, false, true),
                $this->paragraph(['spaceBefore' => 100])
            );
        }

        if ($type === 'list') {
            $this->addDataTable($section, $block['rows'] ?? [], ! ($block['marking'] ?? true));
            if (! empty($block['note'])) {
                $section->addText((string) $block['note'], $this->font(), $this->paragraph(['spaceBefore' => 40]));
            }

            return;
        }

        if ($type === 'narrative') {
            foreach ($block['parts'] ?? [] as $part) {
                $this->addPart($section, $part);
            }

            return;
        }

        if ($type === 'intro_list') {
            if (! empty($block['intro'])) {
                $box = $section->addTable([
                    'layout' => Table::LAYOUT_FIXED,
                    'width' => $this->columnWidth,
                    'unit' => TblWidth::TWIP,
                    'cellMargin' => 30,
                ]);
                $box->addRow(null, ['cantSplit' => true]);
                $this->writeHtml(
                    $box->addCell($this->columnWidth, ['borderSize' => 4, 'borderColor' => '000000']),
                    (string) ($block['intro_html'] ?? SimpleRichText::toHtml((string) $block['intro']))
                );
            }
            $this->addDataTable($section, $block['rows'] ?? [], ! ($block['marking'] ?? false));
            if (! empty($block['note'])) {
                $section->addText((string) $block['note'], $this->font(), $this->paragraph(['spaceBefore' => 40]));
            }

            return;
        }

        if ($type === 'text') {
            foreach ($block['items'] ?? [] as $item) {
                if (($item['title'] ?? '') !== '') {
                    $section->addText(
                        (string) $item['title'],
                        $this->font(BaptismListDocumentLayout::HEADING_PT, true),
                        $this->paragraph(['alignment' => 'center', 'spaceBefore' => 60])
                    );
                }
                if (($item['body'] ?? '') === '') {
                    continue;
                }
                $prefix = '';
                if (($item['mode'] ?? '') !== '') {
                    $prefix .= '('.$item['mode'].') ';
                }
                if (($item['collection_on'] ?? '') !== '') {
                    $prefix .= $item['collection_on'].' — ';
                }
                if (! empty($item['body_html'])) {
                    $this->writeHtml($section, $prefix.SimpleRichText::toHtml((string) $item['body']));
                } else {
                    $section->addText($prefix.$item['body'], $this->font(), $this->paragraph(['alignment' => 'both']));
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $part
     */
    private function addPart(Section $section, array $part): void
    {
        $kind = $part['kind'] ?? 'plain';
        if ($kind === 'html') {
            $this->writeHtml($section, (string) ($part['html'] ?? ''));

            return;
        }
        if ($kind === 'list') {
            if (($part['lead_html'] ?? '') !== '') {
                $this->writeHtml($section, (string) $part['lead_html']);
            } elseif (($part['lead'] ?? '') !== '') {
                $section->addText((string) $part['lead'], $this->font(), $this->paragraph(['alignment' => 'both']));
            }
            foreach ($part['items'] ?? [] as $line) {
                $section->addText('• '.$line, $this->font(), $this->paragraph(['alignment' => 'both']));
            }

            return;
        }

        $text = (string) ($part['text'] ?? '');
        if ($text === '') {
            return;
        }
        foreach (preg_split("/\n+/", $text) ?: [] as $line) {
            if ($line === '') {
                continue;
            }
            $section->addText($line, $this->font(), $this->paragraph(['alignment' => 'both']));
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function addDataTable(Section $section, array $rows, bool $wide): void
    {
        if ($rows === []) {
            return;
        }

        $ratios = array_values($wide ? BaptismListDocumentLayout::WIDE_COLUMNS : BaptismListDocumentLayout::LIST_COLUMNS);
        $widths = $this->splitWidth($this->columnWidth, $ratios);
        $table = $section->addTable([
            'layout' => Table::LAYOUT_FIXED,
            'width' => $this->columnWidth,
            'unit' => TblWidth::TWIP,
            'cellMargin' => 6,
        ]);

        foreach ($rows as $row) {
            $table->addRow(null, ['cantSplit' => true]);
            $alt = (bool) ($row['alt'] ?? false);
            $vMerge = ! empty($row['merged']) ? 'continue' : (($row['span'] ?? 1) > 1 ? 'restart' : null);
            $timeMerge = ! empty($row['time_merged']) ? 'continue' : (($row['time_span'] ?? 1) > 1 ? 'restart' : null);
            $this->addPlainCell($table, $widths[0], (string) ($row['date'] ?? ''), $alt, 'center', $vMerge);
            $this->addPlainCell($table, $widths[1], (string) ($row['weekday'] ?? ''), $alt, 'center', $vMerge);
            $this->addPlainCell($table, $widths[2], (string) ($row['time'] ?? ''), $alt, 'center', $timeMerge);
            $this->addLocationCell($table, $widths[3], $row, $alt, ! $wide);
            if (! $wide) {
                $this->addLibrasCell($table, $widths[4], ! empty($row['libras']), $alt);
                $this->addPlainCell($table, $widths[5], (string) ($row['attendant'] ?? ''), $alt, 'center');
            }
        }
    }

    private function addBanner(Section $section, string $text): void
    {
        $table = $section->addTable([
            'layout' => Table::LAYOUT_FIXED,
            'width' => $this->columnWidth,
            'unit' => TblWidth::TWIP,
            'cellMargin' => 6,
        ]);
        $table->addRow();
        $cell = $table->addCell($this->columnWidth, [
            'bgColor' => 'B3DDF2',
            'borderSize' => 4,
            'borderColor' => '000000',
            'valign' => 'center',
        ]);
        $cell->addText($text, $this->font(BaptismListDocumentLayout::HEADING_PT, true), $this->paragraph([
            'alignment' => 'center',
            'spaceBefore' => 20,
            'spaceAfter' => 20,
        ]));
    }

    /**
     * @param  \PhpOffice\PhpWord\Element\Table  $table
     */
    private function addPlainCell($table, int $width, string $text, bool $alt, string $align, ?string $vMerge = null): void
    {
        $style = $this->cellStyle($alt);
        if ($vMerge !== null) {
            $style['vMerge'] = $vMerge;
        }
        $cell = $table->addCell($width, $style);
        if ($vMerge === 'continue') {
            return;
        }
        $cell->addText($text, $this->font(), $this->paragraph(['alignment' => $align]));
    }

    /**
     * @param  \PhpOffice\PhpWord\Element\Table  $table
     * @param  array<string, mixed>  $row
     */
    private function addLocationCell($table, int $width, array $row, bool $alt, bool $joinedRight): void
    {
        $cell = $table->addCell($width, $this->cellStyle($alt, $joinedRight ? 'right' : null));
        $run = $cell->addTextRun($this->paragraph());
        $lines = BaptismListReportBuilder::locationLines((string) ($row['location'] ?? ''), $joinedRight);
        if ($lines === []) {
            $run->addText('', $this->font());
        }
        foreach ($lines as $index => $line) {
            if ($index > 0) {
                $run->addTextBreak();
            }
            $run->addText(str_replace('-', "\u{2011}", $line), $this->font(BaptismListDocumentLayout::BODY_PT));
        }
        if (! $joinedRight && ! empty($row['libras'])) {
            $run->addText(' ', $this->font());
            $this->addLibrasIcon($run);
        }
    }

    /**
     * @param  \PhpOffice\PhpWord\Element\Table  $table
     */
    private function addLibrasCell($table, int $width, bool $libras, bool $alt): void
    {
        $cell = $table->addCell($width, $this->cellStyle($alt, 'left'));
        $run = $cell->addTextRun($this->paragraph(['alignment' => 'right']));
        if (! $libras) {
            $run->addText('', $this->font());

            return;
        }
        $this->addLibrasIcon($run);
    }

    /**
     * @param  TextRun  $run
     */
    private function addLibrasIcon($run): void
    {
        $icon = BaptismListDocumentBlocks::librasIconPath();
        if (! is_file($icon)) {
            $run->addText('L', $this->font(BaptismListDocumentLayout::BODY_PT, false, null, true));

            return;
        }

        $size = BaptismListDocumentLayout::LIBRAS_ICON_PT;
        $run->addImage($icon, [
            'width' => $size,
            'height' => $size,
            'wrappingStyle' => 'inline',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function cellStyle(bool $alt, ?string $openSide = null): array
    {
        $style = [
            'borderSize' => 4,
            'borderColor' => '000000',
            'valign' => 'center',
        ];
        if ($openSide === 'right') {
            $style['borderRightStyle'] = 'nil';
        } elseif ($openSide === 'left') {
            $style['borderLeftStyle'] = 'nil';
        }
        if ($alt) {
            $style['bgColor'] = 'D9D9D9';
        }

        return $style;
    }

    /**
     * @param  list<float>  $ratios
     * @return list<int>
     */
    private function splitWidth(int $total, array $ratios): array
    {
        $widths = [];
        $used = 0;
        $last = count($ratios) - 1;
        foreach ($ratios as $index => $ratio) {
            if ($index === $last) {
                $widths[] = $total - $used;

                break;
            }
            $width = (int) round($total * $ratio);
            $widths[] = $width;
            $used += $width;
        }

        return $widths;
    }

    private function writeHtml(AbstractContainer $section, string $html): void
    {
        $html = trim($html);
        if ($html === '') {
            return;
        }

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><html><body>'.$html.'</body></html>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $body = $dom->getElementsByTagName('body')->item(0);
        if (! $body instanceof DOMElement) {
            $section->addText(htmlspecialchars(trim(html_entity_decode(strip_tags($html))), ENT_XML1 | ENT_QUOTES, 'UTF-8'), $this->font(), $this->paragraph(['alignment' => 'both']));

            return;
        }

        $this->writeBlockNodes($section, $body);
    }

    private function writeBlockNodes(AbstractContainer $section, DOMNode $node): void
    {
        $run = null;
        foreach ($node->childNodes as $child) {
            $tag = $child instanceof DOMElement ? strtolower($child->nodeName) : '';
            if (! in_array($tag, ['ul', 'ol', 'p', 'div', 'br'], true)) {
                if ($child->nodeType === XML_TEXT_NODE && trim($child->textContent ?? '') === '' && $run === null) {
                    continue;
                }
                if ($child->nodeType !== XML_TEXT_NODE && ! $child instanceof DOMElement) {
                    continue;
                }
                $wrapper = $child->ownerDocument->createElement('span');
                $wrapper->appendChild($child->nodeType === XML_TEXT_NODE && $run === null
                    ? $child->ownerDocument->createTextNode(ltrim($child->textContent ?? ''))
                    : $child->cloneNode(true));
                $run ??= $section->addTextRun($this->paragraph(['alignment' => 'both']));
                $this->appendInline($run, $wrapper, []);

                continue;
            }
            $run = null;
            if ($tag === 'p' || $tag === 'div') {
                $this->writeBlockNodes($section, $child);

                continue;
            }
            if ($tag === 'ul' || $tag === 'ol') {
                foreach ($child->childNodes as $item) {
                    if (! $item instanceof DOMElement || strtolower($item->nodeName) !== 'li') {
                        continue;
                    }
                    $run = $section->addTextRun($this->paragraph(['alignment' => 'both']));
                    $run->addText('• ', $this->font());
                    $this->appendInline($run, $item, []);
                }

                continue;
            }
        }
    }

    /**
     * @param  TextRun  $run
     * @param  array<string, mixed>  $style
     */
    private function appendInline($run, DOMNode $node, array $style): void
    {
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $text = $child->textContent ?? '';
                if ($text !== '') {
                    $run->addText(htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8'), $this->font(BaptismListDocumentLayout::BODY_PT, (bool) ($style['bold'] ?? false), null, (bool) ($style['italic'] ?? false), (bool) ($style['underline'] ?? false)));
                }

                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->nodeName);
            if ($tag === 'br') {
                $run->addTextBreak();

                continue;
            }
            $next = $style;
            if ($tag === 'b' || $tag === 'strong') {
                $next['bold'] = true;
            } elseif ($tag === 'i' || $tag === 'em') {
                $next['italic'] = true;
            } elseif ($tag === 'u') {
                $next['underline'] = true;
            }
            $this->appendInline($run, $child, $next);
        }
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function paragraph(array $extra = []): array
    {
        return $extra + [
            'spaceBefore' => 0,
            'spaceAfter' => 0,
            // PhpWord soma 240 ao valor de spacing quando a regra é auto.
            // lineHeight 1 vira w:line="240" (entrelinha simples).
            'lineHeight' => BaptismListDocumentLayout::LINE_HEIGHT,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function font(float $size = BaptismListDocumentLayout::BODY_PT, bool $bold = false, ?string $color = null, bool $italic = false, bool $underline = false): array
    {
        $font = [
            'name' => BaptismListDocumentLayout::FONT,
            'size' => $size,
        ];
        if ($bold) {
            $font['bold'] = true;
        }
        if ($italic) {
            $font['italic'] = true;
        }
        if ($underline) {
            $font['underline'] = 'single';
        }
        if ($color) {
            $font['color'] = $color;
        }

        return $font;
    }
}
