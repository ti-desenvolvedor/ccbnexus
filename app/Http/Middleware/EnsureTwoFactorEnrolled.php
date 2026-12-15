<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Auth\ImpersonationService;
use App\Services\Auth\TwoFactorService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Conta que exige 2FA e ainda não ativou só alcança o perfil (onde ativa) e o logout.
 */
class EnsureTwoFactorEnrolled
{
    private const ALLOWED_ROUTES = [
        'profile',
        'profile.two-factor.*',
        'logout',
        'verification.*',
        'password.confirm',
        'impersonation.stop',
        'livewire.*',
        'default.livewire.update',
        'two-factor.*',
        'terms',
    ];

    public function __construct(private TwoFactorService $twoFactor)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User
            || $request->routeIs(...self::ALLOWED_ROUTES)
            || $request->session()->has(ImpersonationService::SESSION_KEY)
            || ! $this->twoFactor->mustEnroll($user)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, __('Ative a verificação em duas etapas no perfil.'));
        }

        return redirect()->to(route('profile').'#two-factor')
            ->with('status', __('Ative a verificação em duas etapas para continuar.'));
    }
}
