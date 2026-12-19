<?php

namespace App\Services\Security;

use App\Mail\SecurityAlertMail;
use App\Models\SystemMessage;
use App\Models\SystemMessageRecipient;
use App\Models\User;
use App\Services\Messaging\SystemMessageService;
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
        $emailStatus = SystemMessageRecipient::STATUS_SKIPPED;

        if ($recipients !== []) {
            try {
                Mail::to($recipients)->send(new SecurityAlertMail($type, $summary, $context));
                $emailStatus = SystemMessageRecipient::STATUS_SENT;
            } catch (Throwable $e) {
                $emailStatus = SystemMessageRecipient::STATUS_FAILED;
                Log::error('security.alert_mail_failed', ['type' => $type, 'error' => $e->getMessage()]);
            }
        }

        $this->mirrorInbox($type, $summary, $context, $emailStatus);
    }

    /**
     * @param  array<string, scalar|null>  $context
     */
    private function mirrorInbox(string $type, string $summary, array $context, string $emailStatus): void
    {
        try {
            $admins = User::query()->where('is_super_admin', true)->pluck('id')->all();
            if ($admins === []) {
                return;
            }

            app(SystemMessageService::class)->publish([
                'kind' => SystemMessage::KIND_ALERT,
                'subject' => __('Alerta de segurança: :title', ['title' => strtok($summary, "\n")]),
                'body' => $summary,
                'regional_id' => null,
                'created_by' => null,
                'meta' => ['type' => $type, 'context' => $context],
                'email_status' => $emailStatus,
                'whatsapp_status' => SystemMessageRecipient::STATUS_SKIPPED,
            ], $admins);
        } catch (Throwable $e) {
            Log::error('security.alert_inbox_failed', ['type' => $type, 'error' => $e->getMessage()]);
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
