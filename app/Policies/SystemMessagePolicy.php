<?php

namespace App\Policies;

use App\Models\SystemMessage;
use App\Models\User;

class SystemMessagePolicy
{
    public const PERMISSION_MANAGE = 'gerenciar_mensagens_sistema';

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, SystemMessage $message): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->can(self::PERMISSION_MANAGE)) {
            if ($message->regional_id === null) {
                return false;
            }

            return in_array((int) $message->regional_id, $user->accessibleRegionalIds(), true);
        }

        return $message->recipients()->where('user_id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can(self::PERMISSION_MANAGE);
    }

    public function manage(User $user): bool
    {
        return $this->create($user);
    }

    public function analyze(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, SystemMessage $message): bool
    {
        return $this->view($user, $message) && $this->manage($user);
    }
}
