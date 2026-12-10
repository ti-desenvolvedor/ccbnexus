<?php

namespace App\Services;

use App\Models\AccessRequest;
use App\Models\User;
use App\Services\Auth\AccessWelcomeMailer;
use App\Support\PasswordStrength;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AccessRequestService
{
    public function __construct(
        protected AccessWelcomeMailer $welcome,
    ) {}

    /**
     * Aprova pedido, cria utilizador (se ainda não existir) e atribui role Visualizador por defeito.
     */
    public function approve(AccessRequest $request, User $reviewer, ?string $note = null, ?string $roleName = 'Visualizador'): User
    {
        if ($request->status !== 'pending') {
            throw new InvalidArgumentException(__('Este pedido já foi decidido.'));
        }

        $isNewAccount = false;

        $user = DB::transaction(function () use ($request, $reviewer, $note, $roleName, &$isNewAccount) {
            $existing = User::query()->where('email', $request->email)->first();

            if ($existing) {
                $user = $existing;
            } else {
                $isNewAccount = true;
                $password = Str::password(16);
                $user = new User([
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    ...PasswordStrength::stored($password),
                    'regional_id' => $request->regional_id,
                    'administration_id' => $request->administration_id,
                ]);
                $user->forceFill(['email_verified_at' => now(), 'is_super_admin' => false])->save();
            }

            $safeRole = $this->safeRoleName($reviewer, $roleName);
            if ($safeRole && ! $user->hasRole($safeRole)) {
                $user->assignRole($safeRole);
            }

            $request->update([
                'status' => 'approved',
                'reviewed_by_user_id' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => $note,
                'provisioned_user_id' => $user->id,
            ]);

            return $user;
        });

        $this->welcome->send($request, $user, $reviewer, $isNewAccount);

        return $user;
    }

    public function reject(AccessRequest $request, User $reviewer, ?string $note = null): void
    {
        if ($request->status !== 'pending') {
            throw new InvalidArgumentException(__('Este pedido já foi decidido.'));
        }

        if ($note === null || trim($note) === '') {
            throw new InvalidArgumentException(__('Justificativa obrigatória para rejeitar.'));
        }

        $request->update([
            'status' => 'rejected',
            'reviewed_by_user_id' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $note,
        ]);
    }

    /**
     * Reenvia a mensagem de boas-vindas (versão actual do e-mail) para um pedido já aprovado.
     */
    public function resendWelcome(AccessRequest $request, User $reviewer): bool
    {
        if ($request->status !== 'approved') {
            throw new InvalidArgumentException(__('Só é possível reenviar a mensagem de pedidos aprovados.'));
        }

        $user = $request->provisioned_user_id
            ? User::query()->find($request->provisioned_user_id)
            : User::query()->where('email', $request->email)->first();

        if (! $user) {
            throw new InvalidArgumentException(__('Não há utilizador associado a este pedido.'));
        }

        $request->loadMissing('regional');

        return $this->welcome->resend($request, $user, $reviewer);
    }

    protected function safeRoleName(User $reviewer, ?string $roleName): ?string
    {
        $roleName = $roleName ?: 'Visualizador';
        $blocked = ['Administrador'];

        if (in_array($roleName, $blocked, true) && ! $reviewer->isSuperAdmin()) {
            return 'Visualizador';
        }

        return $roleName;
    }
}
