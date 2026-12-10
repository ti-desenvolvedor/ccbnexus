<?php

namespace App\Services\Auth;

use App\Mail\AccessApprovedWelcomeMail;
use App\Models\AccessRequest;
use App\Models\SystemMessage;
use App\Models\SystemMessageRecipient;
use App\Models\User;
use App\Services\Messaging\SystemMessageService;
use App\Support\PasswordStrength;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Throwable;

class AccessWelcomeMailer
{
    /**
     * Envia a mensagem de boas-vindas da aprovação.
     * Conta nova recebe link para criar a senha; conta existente recebe o link de entrada.
     * Falha de envio não desfaz a aprovação: fica registada no pedido para o aprovador ver.
     */
    public function send(AccessRequest $request, User $user, User $reviewer, bool $isNewAccount): bool
    {
        return $this->dispatch($request, $user, $reviewer, $isNewAccount, resend: false);
    }

    /**
     * Reenvia a mensagem actual (útil quando o texto do e-mail mudou).
     * Conta com senha fraca/desconhecida volta a receber link de criar senha.
     */
    public function resend(AccessRequest $request, User $user, User $reviewer): bool
    {
        $recorded = $request->meta['welcome_mail'] ?? null;

        // Sem meta = aprovação antiga/sem envio: a conta foi criada com senha aleatória
        // e o utilizador precisa do link de criar senha (não do link de login).
        $needsPassword = $recorded === null
            || (bool) ($recorded['needs_password'] ?? false)
            || PasswordStrength::needsChange($user->password_strength);

        return $this->dispatch($request, $user, $reviewer, $needsPassword, resend: true);
    }

    private function dispatch(
        AccessRequest $request,
        User $user,
        User $reviewer,
        bool $needsPassword,
        bool $resend,
    ): bool {
        if (! filled($user->email)) {
            $this->record($request, $reviewer, $user, false, $needsPassword, $resend);

            return false;
        }

        try {
            $loginUrl = route('login');
            $actionUrl = $needsPassword
                ? url(route('password.reset', [
                    'token' => Password::broker()->createToken($user),
                    'email' => $user->email,
                ], false))
                : $loginUrl;

            Mail::send(new AccessApprovedWelcomeMail(
                email: $user->email,
                name: $user->name,
                actionUrl: $actionUrl,
                needsPassword: $needsPassword,
                minutes: (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60),
                loginUrl: $loginUrl,
                forgotUrl: route('password.request'),
                regionalName: $request->regional?->name,
            ));
            $emailStatus = SystemMessageRecipient::STATUS_SENT;
        } catch (Throwable $e) {
            report($e);
            $this->mirrorInbox($request, $user, $reviewer, $needsPassword, SystemMessageRecipient::STATUS_FAILED);
            $this->record($request, $reviewer, $user, false, $needsPassword, $resend);

            return false;
        }

        $this->mirrorInbox($request, $user, $reviewer, $needsPassword, $emailStatus);
        $this->record($request, $reviewer, $user, true, $needsPassword, $resend);

        return true;
    }

    private function mirrorInbox(
        AccessRequest $request,
        User $user,
        User $reviewer,
        bool $needsPassword,
        string $emailStatus,
    ): void {
        try {
            $body = $needsPassword
                ? __('O seu acesso foi aprovado. Utilize o e-mail para criar a senha e entrar no CCB Nexus.')
                : __('O seu acesso foi aprovado. Entre no CCB Nexus com o seu e-mail e senha.');

            app(SystemMessageService::class)->publish([
                'kind' => SystemMessage::KIND_MESSAGE,
                'subject' => __('Bem-vindo ao CCB Nexus — acesso aprovado'),
                'body' => $body,
                'regional_id' => $request->regional_id,
                'created_by' => $reviewer->id,
                'source' => $request,
                'meta' => ['type' => 'access_welcome', 'needs_password' => $needsPassword],
                'email_status' => $emailStatus,
                'whatsapp_status' => SystemMessageRecipient::STATUS_SKIPPED,
            ], [$user]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function record(
        AccessRequest $request,
        User $reviewer,
        User $user,
        bool $sent,
        bool $needsPassword,
        bool $resend,
    ): void {
        $meta = $request->meta ?? [];
        $meta['welcome_mail'] = [
            'sent' => $sent,
            'at' => now()->toIso8601String(),
            'needs_password' => $needsPassword,
            'resend' => $resend,
        ];
        $request->forceFill(['meta' => $meta])->saveQuietly();

        $event = $sent
            ? ($resend ? 'access_welcome_mail_resent' : 'access_welcome_mail_sent')
            : ($resend ? 'access_welcome_mail_resend_failed' : 'access_welcome_mail_failed');

        activity()
            ->causedBy($reviewer)
            ->performedOn($user)
            ->event($event)
            ->withProperties(['access_request_id' => $request->id, 'target_id' => $user->id, 'resend' => $resend])
            ->log($sent
                ? ($resend ? 'Mensagem de boas-vindas reenviada' : 'Mensagem de boas-vindas enviada')
                : ($resend ? 'Falha ao reenviar a mensagem de boas-vindas' : 'Falha ao enviar a mensagem de boas-vindas'));
    }
}
