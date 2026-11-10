<?php

namespace App\Http\Controllers;

use App\Services\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class TwoFactorEnrollmentController extends Controller
{
    public function begin(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        try {
            $twoFactor->beginEnrollment($request->user());
        } catch (RuntimeException $e) {
            return redirect()
                ->to(route('profile').'#two-factor')
                ->with('status', $e->getMessage());
        }

        return redirect()
            ->to(route('profile').'#two-factor')
            ->with('status', __('Leia o QR code ou digite a chave no aplicativo autenticador.'));
    }

    public function confirm(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10'],
        ]);

        try {
            $codes = $twoFactor->confirm($request->user(), $validated['code']);
        } catch (RuntimeException $e) {
            return redirect()
                ->to(route('profile').'#two-factor')
                ->withErrors(['code' => $e->getMessage()]);
        }

        if ($codes === []) {
            return redirect()
                ->to(route('profile').'#two-factor')
                ->withErrors(['code' => __('Código inválido. Confira a hora do celular e tente o código seguinte.')]);
        }

        return redirect()
            ->to(route('profile').'#two-factor')
            ->with('two_factor_recovery_codes', $codes)
            ->with('status', __('Verificação em duas etapas ativada. Guarde os códigos de recuperação.'));
    }

    public function cancel(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasTwoFactorEnabled()) {
            $user->forceFill(['two_factor_secret' => null])->save();
        }

        return redirect()->to(route('profile').'#two-factor');
    }
}
