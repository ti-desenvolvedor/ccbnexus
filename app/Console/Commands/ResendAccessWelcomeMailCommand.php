<?php

namespace App\Console\Commands;

use App\Models\AccessRequest;
use App\Models\User;
use App\Services\AccessRequestService;
use Illuminate\Console\Command;

class ResendAccessWelcomeMailCommand extends Command
{
    protected $signature = 'nexus:resend-welcome-mail
        {--email= : Reenviar só para este e-mail}
        {--failed : Só pedidos em que o envio anterior falhou}
        {--dry-run : Lista os destinatários sem enviar}';

    protected $description = 'Reenvia a mensagem de boas-vindas (após aprovação) com o texto actual.';

    public function handle(AccessRequestService $access): int
    {
        $email = trim((string) $this->option('email'));
        $onlyFailed = (bool) $this->option('failed');
        $dryRun = (bool) $this->option('dry-run');

        $query = AccessRequest::query()
            ->with(['regional'])
            ->where('status', 'approved')
            ->orderBy('id');

        if ($email !== '') {
            $query->where('email', $email);
        }

        $rows = $query->get()->filter(function (AccessRequest $request) use ($onlyFailed) {
            $sent = (bool) ($request->meta['welcome_mail']['sent'] ?? false);

            return $onlyFailed ? ! $sent : $sent;
        })->values();

        if ($rows->isEmpty()) {
            $this->warn('Nenhum pedido aprovado corresponde aos filtros.');

            return self::SUCCESS;
        }

        $this->table(
            ['id', 'nome', 'email', 'regional', 'último envio'],
            $rows->map(fn (AccessRequest $r) => [
                $r->id,
                $r->name,
                $r->email,
                $r->regional?->name ?? '—',
                $r->meta['welcome_mail']['at'] ?? '—',
            ])->all(),
        );

        if ($dryRun) {
            $this->info('Dry-run: '.$rows->count().' mensagem(ns) seriam reenviada(s).');

            return self::SUCCESS;
        }

        $reviewer = User::query()->where('is_super_admin', true)->orderBy('id')->first()
            ?? User::query()->orderBy('id')->first();

        if (! $reviewer) {
            $this->error('Não há utilizador para registar a auditoria do reenvio.');

            return self::FAILURE;
        }

        $ok = 0;
        $fail = 0;
        foreach ($rows as $request) {
            try {
                if ($access->resendWelcome($request, $reviewer)) {
                    $ok++;
                    $this->line('OK  '.$request->email);
                } else {
                    $fail++;
                    $this->warn('FALHA  '.$request->email);
                }
            } catch (\Throwable $e) {
                $fail++;
                $this->error('ERRO  '.$request->email.': '.$e->getMessage());
            }
        }

        $this->info("Reenviadas: {$ok}. Falhas: {$fail}.");

        return $fail > 0 ? self::FAILURE : self::SUCCESS;
    }
}
