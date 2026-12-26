<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use App\Services\ScopedAccessService;

class EventPolicy
{
    public function __construct(
        protected ScopedAccessService $scopedAccess,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('visualizar_evento');
    }

    public function view(User $user, Event $event): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($event->regional_id === null) {
            return false;
        }

        return $this->scopedAccess->canOnEvent($user, 'visualizar_evento', $event);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('criar_evento');
    }

    /** Telas de edição em lote; cada evento ainda passa por update(). */
    public function updateAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('editar_evento');
    }

    public function update(User $user, Event $event): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $this->scopedAccess->canOnEvent($user, 'editar_evento', $event);
    }

    public function cancel(User $user, Event $event): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $this->scopedAccess->canOnEvent($user, 'cancelar_evento', $event);
    }

    public function deleteAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('excluir_evento');
    }

    public function delete(User $user, Event $event): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $this->scopedAccess->canOnEvent($user, 'excluir_evento', $event);
    }

    public function approve(User $user, Event $event): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $this->scopedAccess->canOnEvent($user, 'aprovar_evento', $event);
    }

    /**
     * Utilizador autenticado pode registar a sua confirmação de participação / refeições.
     */
    public function respond(User $user, Event $event): bool
    {
        if ($event->status === 'cancelled') {
            return false;
        }

        return $this->view($user, $event);
    }
}
