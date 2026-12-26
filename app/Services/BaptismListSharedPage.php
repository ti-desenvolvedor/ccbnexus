<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\BaptismListShareLink;
use App\Models\User;
use Carbon\Carbon;

/**
 * Página pública de revisão: as mesmas folhas A4 da pré-visualização, com barra de topo,
 * marca d'água (na tela; no papel só na prévia) e bloqueio de seleção/cópia. Não há ficheiro para baixar.
 */
class BaptismListSharedPage
{
    /**
     * @param  array{mode: string, checks: int, checkedByMe: bool, canApprove: bool}  $review
     */
    public function html(BaptismListShareLink $link, BaptismListReport $report, string $nonce, array $review, ?User $viewer = null, ?string $ip = null): string
    {
        $sheet = BaptismListSheetPreview::html(
            $report,
            fn (string $file): string => route('baptism-list.shared.font', [$link->token, $file]),
        );

        $tz = BaptismListDocumentBlocks::DISPLAY_TIMEZONE;
        $approvedAt = $this->approvedAt($report);
        $accessLabel = now()->timezone($tz)->format('d/m/Y H:i');
        $watermark = $approvedAt
            ? __('APROVADA EM :date', ['date' => $approvedAt->timezone($tz)->format('d/m/Y')])
            : __('PRÉVIA — NÃO OFICIAL');

        $data = [
            'link' => $link,
            'report' => $report,
            'nonce' => $nonce,
            'review' => $review,
            'approved' => $approvedAt !== null,
            'approvedAtLabel' => $approvedAt?->timezone($tz)->format('d/m/Y H:i'),
            'expiresLabel' => $link->expires_at->timezone($tz)->format('d/m/Y H:i'),
            'watermarkCss' => $this->cssString(implode("\n", [
                $watermark,
                $viewer ? $viewer->name.' · '.$viewer->email : __('Visitante · IP :ip', ['ip' => $ip ?? '?']),
                __('Acesso em :at', ['at' => $accessLabel]),
            ])),
        ];

        $head = view('public.baptism-list-shared.head', $data)->render();
        $bar = view('public.baptism-list-shared.bar', $data)->render();

        $tail = view('public.baptism-list-shared.tail', $data)->render();

        $sheet = str_replace('</head>', $head.'</head>', $sheet);
        $sheet = preg_replace('/<body\b[^>]*>/', '$0'.str_replace(['\\', '$'], ['\\\\', '\\$'], $bar), $sheet, 1) ?? $sheet;
        $closing = strrpos($sheet, '</body>');

        return $closing === false ? $sheet.$tail : substr_replace($sheet, $tail, $closing, 0);
    }

    protected function approvedAt(BaptismListReport $report): ?Carbon
    {
        $publication = $report->meta['publication'] ?? null;
        if ($report->status !== BaptismListReport::STATUS_READY || ! is_array($publication) || empty($publication['approved_by'])) {
            return null;
        }

        return Carbon::parse($publication['approved_at'] ?? $report->updated_at);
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
