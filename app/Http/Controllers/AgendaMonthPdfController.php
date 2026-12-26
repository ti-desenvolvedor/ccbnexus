<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * O PDF anual da agenda é gerado na Secretaria (relatório com revisões e aprovação).
 * Links antigos da agenda caem na página nova, no mesmo ano.
 */
class AgendaMonthPdfController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        try {
            $year = Carbon::parse((string) $request->query('cursor', now()->toDateString()))->year;
        } catch (\Throwable) {
            $year = now()->year;
        }

        return redirect()->route('secretaria.agenda-report', ['ano' => $year]);
    }
}
