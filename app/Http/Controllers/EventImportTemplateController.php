<?php

namespace App\Http\Controllers;

use App\Models\ImportBatch;
use App\Services\Imports\EventImportTemplate;
use App\Services\OrganizationalContextService;
use App\Services\ScopedAccessService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventImportTemplateController extends Controller
{
    public function __invoke(Request $request, OrganizationalContextService $context, ScopedAccessService $scopedAccess, EventImportTemplate $template): StreamedResponse
    {
        $this->authorize('create', ImportBatch::class);

        $regionalId = $context->activeRegionalId();
        abort_unless($regionalId !== null, 403);
        abort_unless($scopedAccess->canInScope($request->user(), 'importar_eventos', $regionalId, $context->activeAdministrationId()), 403);

        $spreadsheet = $template->build((int) $regionalId);

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'modelo-importacao-eventos.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
