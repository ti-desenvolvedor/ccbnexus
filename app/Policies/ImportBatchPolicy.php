<?php

namespace App\Policies;

use App\Models\ImportBatch;
use App\Models\User;
use App\Services\ScopedAccessService;

class ImportBatchPolicy
{
    public function __construct(
        protected ScopedAccessService $scopedAccess,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('importar_eventos');
    }

    public function view(User $user, ImportBatch $batch): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! $this->viewAny($user)) {
            return false;
        }

        return $this->scopedAccess->canInScope(
            $user,
            'importar_eventos',
            (int) $batch->regional_id,
            $batch->administration_id ? (int) $batch->administration_id : null,
        );
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || ($user->can('importar_eventos') && $user->can('criar_evento'));
    }

    /**
     * Revisar linhas e confirmar: só quem enviou (ou super-admin), com o lote em revisão.
     */
    public function review(User $user, ImportBatch $batch): bool
    {
        if ($batch->status !== ImportBatch::STATUS_REVIEW) {
            return false;
        }

        return $this->ownsOrSuper($user, $batch) && $this->view($user, $batch);
    }

    public function cancel(User $user, ImportBatch $batch): bool
    {
        if (! in_array($batch->status, [ImportBatch::STATUS_UPLOADED, ImportBatch::STATUS_PARSING, ImportBatch::STATUS_REVIEW], true)) {
            return false;
        }

        return $this->ownsOrSuper($user, $batch) && $this->view($user, $batch);
    }

    private function ownsOrSuper(User $user, ImportBatch $batch): bool
    {
        return $user->isSuperAdmin() || (int) $batch->user_id === (int) $user->id;
    }
}
