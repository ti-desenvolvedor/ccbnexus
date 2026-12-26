<?php

namespace App\Http\Controllers;

use App\Models\AgendaReport;
use App\Services\Agenda\AgendaReportScreen;
use App\Services\Agenda\AgendaYearBook;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AgendaReportFileController extends Controller
{
    public function pdf(Request $request, AgendaReport $report): Response
    {
        abort_unless($request->user()?->can('view', $report), 403);

        ini_set('memory_limit', '512M');

        activity()
            ->performedOn($report)
            ->causedBy($request->user())
            ->event('agenda_report_downloaded')
            ->withProperties(['regional_id' => $report->regional_id, 'administration_id' => $report->administration_id, 'year' => $report->year, 'revision' => $report->revision])
            ->log('PDF do relatório da agenda baixado');

        return Pdf::loadView('reports.agenda.year-book', $report->document)
            ->setPaper('a4', 'portrait')
            ->setOption('font_height_ratio', AgendaYearBook::PDF_FONT_HEIGHT_RATIO)
            ->download($report->fileName());
    }

    public function preview(Request $request, AgendaReport $report, AgendaReportScreen $screen): Response
    {
        abort_unless($request->user()?->can('view', $report), 403);

        return response($screen->internal($report), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    public function font(string $file): Response
    {
        return response()->file(AgendaReportScreen::fontPath($file), [
            'Content-Type' => 'font/ttf',
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ]);
    }
}
