<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Anti-spam do pedido de acesso público. O throttle da rota só cobre o GET da
 * página; os envios passam por /livewire/update, por isso o limite fica aqui.
 */
class AccessRequestSubmissionGuard
{
    private const DECAY_SECONDS = 3600;

    public function isBot(string $honeypot): bool
    {
        if (trim($honeypot) === '') {
            return false;
        }

        Log::notice('access_request.honeypot', ['ip' => request()->ip()]);

        return true;
    }

    public function captchaRequired(?string $ip): bool
    {
        return RateLimiter::attempts($this->key($ip)) >= $this->captchaAfter();
    }

    /**
     * @throws ValidationException
     */
    public function ensureAllowed(?string $ip, string $captchaInput): void
    {
        $key = $this->key($ip);

        if (RateLimiter::tooManyAttempts($key, $this->maxPerHour())) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            throw ValidationException::withMessages([
                'captcha' => __('Muitos pedidos a partir desta rede. Tente de novo em :minutes min.', ['minutes' => $minutes]),
            ]);
        }

        if (! $this->captchaRequired($ip)) {
            return;
        }

        $captcha = LoginCaptcha::for('access_request');

        if (! $captcha->matches($captchaInput)) {
            $captcha->issue();

            throw ValidationException::withMessages([
                'captcha' => __('O código da imagem não confere.'),
            ]);
        }
    }

    public function recordSubmission(?string $ip): void
    {
        RateLimiter::hit($this->key($ip), self::DECAY_SECONDS);
        LoginCaptcha::for('access_request')->forget();

        if ($this->captchaRequired($ip)) {
            LoginCaptcha::for('access_request')->issue();
        }
    }

    private function key(?string $ip): string
    {
        return 'access-request|'.($ip ?? 'unknown');
    }

    private function captchaAfter(): int
    {
        return max(1, (int) config('nexus.access_request.captcha_after', 2));
    }

    private function maxPerHour(): int
    {
        return max(1, (int) config('nexus.access_request.max_per_hour', 6));
    }
}
