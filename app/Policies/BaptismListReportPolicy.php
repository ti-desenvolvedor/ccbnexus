<?php

namespace App\Policies;

use App\Models\BaptismListReport;
use App\Models\User;

class BaptismListReportPolicy
{
    public function view(User $user, BaptismListReport $report): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! $user->can('visualizar_relatorios')) {
            return false;
        }

        $report->loadMissing('regional');

        return $report->regional !== null && $user->canAccessRegional($report->regional);
    }

    public function check(User $user, BaptismListReport $report): bool
    {
        if (! in_array($report->status, [BaptismListReport::STATUS_DRAFT, BaptismListReport::STATUS_READY], true)) {
            return false;
        }

        return $this->view($user, $report);
    }

    public function approve(User $user, BaptismListReport $report): bool
    {
        if (! $user->canMaintainSecretaria()) {
            return false;
        }

        if ($report->status !== BaptismListReport::STATUS_DRAFT) {
            return false;
        }

        return $this->view($user, $report);
    }

    public function reject(User $user, BaptismListReport $report): bool
    {
        return $this->approve($user, $report);
    }

    public function requestApproval(User $user, BaptismListReport $report): bool
    {
        return $this->approve($user, $report);
    }

    /**
     * Gerar, renovar ou revogar o link público de revisão.
     */
    public function share(User $user, BaptismListReport $report): bool
    {
        if ($report->trashed() || ! $user->canMaintainSecretaria()) {
            return false;
        }

        return $this->view($user, $report);
    }

    /**
     * Marcar um ajuste apontado como resolvido (ou reabrir).
     */
    public function resolveAnnotations(User $user, BaptismListReport $report): bool
    {
        return $user->canMaintainSecretaria() && $this->view($user, $report);
    }

    public const PERMISSION_DELETE = 'excluir_lista_batismos';

    public function delete(User $user, BaptismListReport $report): bool
    {
        if (! $user->isSuperAdmin() && ! $user->can(self::PERMISSION_DELETE)) {
            return false;
        }

        return $this->view($user, $report);
    }

    public function restore(User $user, BaptismListReport $report): bool
    {
        if (! $report->trashed()) {
            return false;
        }

        return $this->delete($user, $report);
    }
}
