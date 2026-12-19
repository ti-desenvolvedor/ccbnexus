<?php

namespace App\Services;

use App\Models\BaptismListReport;

/**
 * Folhas A4 para a tela com o mesmo HTML e a mesma paginação em colunas do PDF.
 */
class BaptismListSheetPreview
{
    public const FONT_FILES = [
        'LiberationSansNarrow-Regular.ttf',
        'LiberationSansNarrow-Bold.ttf',
        'LiberationSansNarrow-Italic.ttf',
        'LiberationSansNarrow-BoldItalic.ttf',
    ];

    /**
     * @param  (\Closure(string): string)|null  $fontUrl  URL de cada ficheiro de fonte; por omissão a rota autenticada.
     */
    public static function html(BaptismListReport $report, ?\Closure $fontUrl = null): string
    {
        $html = view('reports.baptism-list.pdf', [
            'report' => $report,
            'sections' => BaptismListDocumentBlocks::orderedSections($report),
            'preview' => true,
            'fontUrl' => $fontUrl,
        ])->render();

        // O ícone em base64 se repetiria em cada linha com Libras a cada clique.
        $inline = BaptismListDocumentBlocks::librasMarkerHtml();
        if (preg_match('/src="(data:image[^"]+)"/', $inline, $match)) {
            $html = str_replace($match[1], asset('images/libras.png'), $html);
        }

        return $html;
    }
}
