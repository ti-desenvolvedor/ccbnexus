<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Login pendente entre a senha certa e o código 2FA. Nada fica autenticado
 * até complete() validar o código.
 */
class TwoFactorChallenge
{
    private const SESSION_KEY = 'login.two_factor';

    public function __construct(private TwoFactorService $twoFactor)
    {
    }

    public function start(User $user, bool $remember): void
    {
        session()->regenerate();
        session()->put(self::SESSION_KEY, [
            'id' => $user->getKey(),
            'remember' => $remember,
            'expires_at' => now()->addMinutes($this->ttlMinutes())->timestamp,
        ]);
        RateLimiter::clear($this->attemptsKey($user));
    }

    public function pendingUser(): ?User
    {
        $pending = session(self::SESSION_KEY);
        if (! is_array($pending) || ($pending['expires_at'] ?? 0) < now()->timestamp) {
            return null;
        }

        $user = User::query()->find($pending['id'] ?? null);

        return $user?->hasTwoFactorEnabled() ? $user : null;
    }

    /**
     * @throws ValidationException
     */
    public function complete(string $code): User
    {
        $user = $this->pendingUser();
        if ($user === null) {
            $this->cancel();

            throw ValidationException::withMessages([
                'code' => __('A sessão de login expirou. Entre de novo com e-mail e senha.'),
            ]);
        }

        $key = $this->attemptsKey($user);

        if (! $this->twoFactor->verify($user, $code)) {
            RateLimiter::hit($key, $this->ttlMinutes() * 60);

            if (RateLimiter::attempts($key) >= $this->maxAttempts()) {
                $this->cancel();
                RateLimiter::clear($key);
                activity('security')
                    ->performedOn($user)
                    ->event('two_factor_challenge_locked')
                    ->withProperties(['ip' => request()->ip()])
                    ->log('Login cancelado após códigos 2FA errados');

                throw ValidationException::withMessages([
                    'code' => __('Muitos códigos errados. Entre de novo com e-mail e senha.'),
                ]);
            }

            throw ValidationException::withMessages([
                'code' => __('Código inválido.'),
            ]);
        }

        $remember = (bool) (session(self::SESSION_KEY)['remember'] ?? false);
        $this->cancel();
        RateLimiter::clear($key);

        Auth::login($user, $remember);
        session()->regenerate();

        return $user;
    }

    public function cancel(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    private function attemptsKey(User $user): string
    {
        return 'two-factor-challenge|'.$user->getKey();
    }

    private function ttlMinutes(): int
    {
        return max(1, (int) config('nexus.two_factor.challenge_ttl_minutes', 5));
    }

    private function maxAttempts(): int
    {
        return max(1, (int) config('nexus.two_factor.max_challenge_attempts', 5));
    }
}
