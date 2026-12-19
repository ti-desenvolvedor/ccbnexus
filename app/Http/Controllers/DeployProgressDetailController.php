<?php

namespace App\Http\Controllers;

use App\Support\DeployProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Nome do arquivo em envio durante o deploy. O JSON público da página de manutenção não traz caminhos.
 */
class DeployProgressDetailController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $path = storage_path('app/'.DeployProgress::DETAIL_PATH);
        $detail = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return response()
            ->json(is_array($detail) ? $detail : ['current_file' => null])
            ->header('Cache-Control', 'no-store, private');
    }
}
