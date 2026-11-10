<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Illuminate\Console\Command;

class ResetTwoFactorCommand extends Command
{
    protected $signature = 'nexus:2fa-reset {email : E-mail da conta} {--reason= : Justificativa (mínimo 10 caracteres)}';

    protected $description = 'Desativa a verificação em duas etapas de uma conta (celular perdido sem códigos de recuperação).';

    public function handle(TwoFactorService $twoFactor): int
    {
        $user = User::query()->where('email', (string) $this->argument('email'))->first();
        if (! $user) {
            $this->error('Conta não encontrada.');

            return self::FAILURE;
        }

        $reason = trim((string) $this->option('reason'));
        if (mb_strlen($reason) < 10) {
            $this->error('Informe --reason com pelo menos 10 caracteres.');

            return self::FAILURE;
        }

        $twoFactor->disable($user, $reason, administrative: true);
        $this->info('2FA desativado. No próximo login a conta volta a ser obrigada a ativar, se as permissões exigirem.');

        return self::SUCCESS;
    }
}
