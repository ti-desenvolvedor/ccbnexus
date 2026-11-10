<?php

namespace App\Services\Security;

use App\Mail\SecurityAlertMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SecurityAlertService
{
    /**
     * @param  array<string, scalar|null>  $context
     * @param  string|null  $dedupKey  mesmo tipo+chave dentro da janela gera um só alerta
     */
    public function notify(string $type, string $summary, array $context = [], ?string $dedupKey = null): void
    {
        $window = max(1, (int) config('nexus.security.alerts.dedup_minutes', 15));
        if ($dedupKey !== null && ! Cache::add('security-alert|'.$type.'|'.$dedupKey, true, now()->addMinutes($window))) {
            return;
        }

        $context = array_merge(['ip' => request()?->ip()], $context);

        Log::warning('security.'.$type, ['summary' => $summary] + $context);

        $recipients = $this->recipients();
        if ($recipients === []) {
            return;
        }

        try {
            Mail::to($recipients)->send(new SecurityAlertMail($type, $summary, $context));
        } catch (Throwable $e) {
            Log::error('security.alert_mail_failed', ['type' => $type, 'error' => $e->getMessage()]);
        }
    }

    /**
     * @return list<string>
     */
    private function recipients(): array
    {
        $raw = config('nexus.security.alerts.emails', '');
        $list = is_array($raw) ? $raw : explode(',', (string) $raw);

        return array_values(array_filter(array_map('trim', $list), fn (string $email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false));
    }
}
