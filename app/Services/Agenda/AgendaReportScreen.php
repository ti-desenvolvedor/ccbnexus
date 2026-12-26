<?php

namespace App\Services\Agenda;

use App\Models\AgendaReport;
use App\Models\AgendaReportShareLink;
use App\Models\User;
use App\Services\BaptismListDocumentBlocks;

/**
 * Prévia em tela do caderno da agenda: as mesmas folhas e fontes do PDF (DejaVu do DomPDF).
 * Na versão pública leva barra, marca d'água e bloqueio de seleção/cópia; não há arquivo para baixar.
 */
class AgendaReportScreen
{
    public const FONT_FACES = [
        ['family' => 'DejaVu Sans', 'file' => 'DejaVuSans.ttf', 'weight' => 'normal'],
        ['family' => 'DejaVu Sans', 'file' => 'DejaVuSans-Bold.ttf', 'weight' => 'bold'],
        ['family' => 'DejaVu Serif', 'file' => 'DejaVuSerif.ttf', 'weight' => 'normal'],
        ['family' => 'DejaVu Serif', 'file' => 'DejaVuSerif-Bold.ttf', 'weight' => 'bold'],
    ];

    public const FONT_FILES = ['DejaVuSans.ttf', 'DejaVuSans-Bold.ttf', 'DejaVuSerif.ttf', 'DejaVuSerif-Bold.ttf'];

    public static function fontPath(string $file): string
    {
        return base_path('vendor/dompdf/dompdf/lib/fonts/'.$file);
    }

    /**
     * Arte do caderno: logo oficial (versão clara sobre o verde da capa) e ornatos.
     * No PDF o DomPDF lê o ficheiro local; na prévia o browser usa a URL pública.
     *
     * @return array{logo: string, rule: string, corners: array{tl: string, tr: string, bl: string, br: string}}
     */
    public static function artwork(bool $forPdf): array
    {
        $src = static function (string $relative) use ($forPdf): string {
            return $forPdf
                ? str_replace('\\', '/', public_path($relative))
                : asset($relative);
        };

        return [
            'logo' => $src('images/logo-ccb-on-dark.png'),
            'rule' => $src('images/agenda/cover-rule.png'),
            'corners' => [
                'tl' => $src('images/agenda/cover-corner-tl.png'),
                'tr' => $src('images/agenda/cover-corner-tr.png'),
                'bl' => $src('images/agenda/cover-corner-bl.png'),
                'br' => $src('images/agenda/cover-corner-br.png'),
            ],
        ];
    }

    public function internal(AgendaReport $report): string
    {
        return view('reports.agenda.year-book-screen', $report->document + [
            'fontUrl' => fn (string $file): string => route('secretaria.agenda-report.font', $file),
        ])->render();
    }

    public function shared(AgendaReportShareLink $link, AgendaReport $report, string $nonce, ?User $viewer, ?string $ip): string
    {
        $tz = BaptismListDocumentBlocks::DISPLAY_TIMEZONE;
        $approved = $report->isApproved();
        $watermark = $approved
            ? __('APROVADA EM :date', ['date' => $report->approved_at?->timezone($tz)->format('d/m/Y')])
            : __('PRÉVIA — NÃO OFICIAL');

        return view('reports.agenda.year-book-screen', $report->document + [
            'fontUrl' => fn (string $file): string => route('agenda-report.shared.font', [$link->token, $file]),
            'shared' => [
                'nonce' => $nonce,
                'approved' => $approved,
                'revision' => $report->label(),
                'approvedAtLabel' => $approved ? $report->approved_at?->timezone($tz)->format('d/m/Y H:i') : null,
                'expiresLabel' => $link->expires_at->timezone($tz)->format('d/m/Y H:i'),
                'watermarkCss' => $this->cssString(implode("\n", [
                    $watermark,
                    $viewer ? $viewer->name.' · '.$viewer->email : __('Visitante · IP :ip', ['ip' => $ip ?? '?']),
                    __('Acesso em :at', ['at' => now()->timezone($tz)->format('d/m/Y H:i')]),
                ])),
            ],
        ])->render();
    }

    /**
     * Texto seguro dentro de content: "..." (quebra de linha vira \A).
     */
    protected function cssString(string $text): string
    {
        $escaped = preg_replace('/[^\p{L}\p{N} \/:·—\-.@_+()\n]/u', '', $text) ?? '';

        return '"'.str_replace("\n", '\\A ', $escaped).'"';
    }
}
