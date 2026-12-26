<?php

namespace App\Services\Agenda;

use App\Models\AgendaReport;
use App\Models\AgendaReportCheck;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Conferir, aprovar e reprovar uma revisão do relatório da agenda.
 * Aprovar exige pelo menos uma conferência; a revisão aprovada não muda mais.
 */
class AgendaReportReview
{
    public function toggleCheck(AgendaReport $report, User $user, ?int $activeRegionalId): AgendaReport
    {
        $this->assertScope($report, $activeRegionalId);

        return DB::transaction(function () use ($report, $user) {
            $locked = AgendaReport::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();
            if (! Gate::forUser($user)->allows('check', $locked)) {
                throw $locked->isDraft()
                    ? new AuthorizationException
                    : ValidationException::withMessages(['review' => [__('Esta revisão já foi aprovada e não aceita conferência.')]]);
            }

            $own = $locked->checks()->where('user_id', $user->id);
            if ($own->exists()) {
                $own->delete();
                $this->log($locked, $user, 'agenda_report_unchecked', 'Conferência do relatório da agenda retirada');
            } else {
                AgendaReportCheck::query()->create([
                    'agenda_report_id' => $locked->id,
                    'user_id' => $user->id,
                    'checked_at' => now(),
                ]);
                $this->log($locked, $user, 'agenda_report_checked', 'Relatório da agenda conferido');
            }

            return $locked->refresh();
        });
    }

    public function approve(AgendaReport $report, User $user, ?int $activeRegionalId): AgendaReport
    {
        $this->assertScope($report, $activeRegionalId);

        return DB::transaction(function () use ($report, $user) {
            $locked = AgendaReport::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();
            $this->assertDecidable($locked, $user, 'review');

            if (! $locked->checks()->exists()) {
                throw ValidationException::withMessages([
                    'review' => [__('É preciso pelo menos uma conferência antes de aprovar.')],
                ]);
            }

            $locked->update([
                'status' => AgendaReport::STATUS_APPROVED,
                'approved_by' => $user->id,
                'approved_at' => now(),
                'rejected_by' => null,
                'rejected_at' => null,
                'rejection_reason' => null,
            ]);
            $this->log($locked, $user, 'agenda_report_approved', 'Relatório da agenda aprovado');

            return $locked->refresh();
        });
    }

    public function reject(AgendaReport $report, User $user, string $reason, ?int $activeRegionalId): AgendaReport
    {
        $this->assertScope($report, $activeRegionalId);

        $reason = trim($reason);
        $length = mb_strlen($reason);
        if ($length < 8 || $length > 500) {
            throw ValidationException::withMessages([
                'rejectionReason' => [__('Escreva o que precisa ser ajustado (8 a 500 caracteres).')],
            ]);
        }

        return DB::transaction(function () use ($report, $user, $reason) {
            $locked = AgendaReport::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();
            $this->assertDecidable($locked, $user, 'rejectionReason');

            $locked->update([
                'rejected_by' => $user->id,
                'rejected_at' => now(),
                'rejection_reason' => $reason,
            ]);
            $this->log($locked, $user, 'agenda_report_rejected', 'Relatório da agenda reprovado', ['reason' => $reason]);

            return $locked->refresh();
        });
    }

    public static function latestApproved(int $regionalId, int $year, ?int $administrationId = null): ?AgendaReport
    {
        return AgendaReport::query()
            ->forScope($regionalId, $year, $administrationId)
            ->where('status', AgendaReport::STATUS_APPROVED)
            ->orderByDesc('revision')
            ->first();
    }

    protected function assertScope(AgendaReport $report, ?int $activeRegionalId): void
    {
        if ($activeRegionalId === null || $activeRegionalId !== (int) $report->regional_id) {
            throw new AuthorizationException;
        }
    }

    protected function assertDecidable(AgendaReport $report, User $user, string $field): void
    {
        if (! $report->isDraft()) {
            throw ValidationException::withMessages([$field => [__('Só uma revisão em rascunho pode ser aprovada ou reprovada.')]]);
        }
        if (! Gate::forUser($user)->allows('approve', $report)) {
            throw new AuthorizationException;
        }
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    protected function log(AgendaReport $report, User $user, string $event, string $description, array $extra = []): void
    {
        activity()
            ->performedOn($report)
            ->causedBy($user)
            ->event($event)
            ->withProperties([
                'regional_id' => $report->regional_id,
                'administration_id' => $report->administration_id,
                'year' => $report->year,
                'revision' => $report->revision,
            ] + $extra)
            ->log($description);
    }
}
