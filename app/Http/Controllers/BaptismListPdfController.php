<?php

namespace App\Http\Controllers;

use App\Models\BaptismListReport;
use App\Services\BaptismListPastDates;
use App\Services\BaptismListPdfRenderer;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BaptismListPdfController extends Controller
{
    public function __invoke(Request $request, BaptismListReport $report, BaptismListPdfRenderer $renderer): Response
    {
        $user = auth()->user();
        abort_unless($user && ($user->isSuperAdmin() || $user->can('visualizar_relatorios')), 403);

        if (! $user->isSuperAdmin()) {
            abort_unless(in_array($report->regional_id, $user->accessibleRegionalIds(), true), 403);
        }

        app(BaptismListPastDates::class)->prune($report);
        $report->load(['items', 'regional']);
        $highlight = $request->query('modelo') === 'destaque';

        $name = sprintf(
            'lista-batismos-%s-R%02d%s.pdf',
            $report->issue_date->format('Y-m-d'),
            $report->revision,
            $highlight ? '-destaque' : ''
        );

        return response($highlight ? $renderer->highlight($report) : $renderer->binary($report), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }
}
