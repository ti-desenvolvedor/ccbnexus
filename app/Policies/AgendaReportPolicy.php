<?php

namespace App\Policies;

use App\Models\Administration;
use App\Models\AgendaReport;
use App\Models\Regional;
use App\Models\User;

class AgendaReportPolicy
{
    public function view(User $user, AgendaReport $report): bool
    {
        $report->loadMissing(['regional', 'administration']);

        return $report->regional !== null
            && $this->viewRegional($user, $report->regional, $report->administration);
    }

    /**
     * Caderno da regional ou, com administração, só daquela administração.
     */
    public function viewRegional(User $user, Regional $regional, ?Administration $administration = null): bool
    {
        if ($administration !== null && (int) $administration->regional_id !== (int) $regional->id) {
            return false;
        }
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('visualizar_relatorios')
            && $user->canAccessRegional($regional)
            && ($administration === null || $user->canAccessAdministration($administration));
    }

    /**
     * Gerar revisão nova ou salvar o padrão da regional (ou da administração).
     */
    public function generate(User $user, Regional $regional, ?Administration $administration = null): bool
    {
        return $user->canMaintainSecretaria() && $this->viewRegional($user, $regional, $administration);
    }

    public function check(User $user, AgendaReport $report): bool
    {
        return $report->isDraft() && $this->view($user, $report);
    }

    public function approve(User $user, AgendaReport $report): bool
    {
        return $user->canMaintainSecretaria() && $report->isDraft() && $this->view($user, $report);
    }

    public function reject(User $user, AgendaReport $report): bool
    {
        return $this->approve($user, $report);
    }

    /**
     * Gerar, renovar ou revogar link público.
     */
    public function share(User $user, AgendaReport $report): bool
    {
        return ! $report->trashed() && $user->canMaintainSecretaria() && $this->view($user, $report);
    }

    public const PERMISSION_DELETE = 'excluir_relatorio_agenda';

    public function delete(User $user, AgendaReport $report): bool
    {
        if ($report->trashed()) {
            return false;
        }

        if (! $user->isSuperAdmin() && ! $user->can(self::PERMISSION_DELETE)) {
            return false;
        }

        return $this->view($user, $report);
    }

    public function restore(User $user, AgendaReport $report): bool
    {
        if (! $report->trashed()) {
            return false;
        }

        if (! $user->isSuperAdmin() && ! $user->can(self::PERMISSION_DELETE)) {
            return false;
        }

        return $this->view($user, $report);
    }
}
