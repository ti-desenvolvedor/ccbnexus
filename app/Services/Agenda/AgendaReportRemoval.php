<?php

namespace App\Services\Agenda;

use App\Models\AgendaReport;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Exclusão recuperável de uma revisão do relatório da agenda.
 * A revisão some da lista, do PDF e dos links; o número não volta a ser usado.
 */
class AgendaReportRemoval
{
    public function delete(AgendaReport $report, User $user, string $reason, ?int $activeRegionalId, ?int $activeAdministrationId): void
    {
        $this->assertScope($report, $activeRegionalId, $activeAdministrationId);
        if (! Gate::forUser($user)->allows('delete', $report)) {
            throw new AuthorizationException;
        }

        $reason = trim($reason);

        DB::transaction(function () use ($report, $user, $reason) {
            $locked = AgendaReport::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();

            if ($locked->isApproved()) {
                $length = mb_strlen($reason);
                if ($length < 8 || $length > 500) {
                    throw ValidationException::withMessages([
                        'deletion_reason' => [__('Diga por que a revisão aprovada vai ser excluída.')],
                    ]);
                }
            }

            activity()
                ->performedOn($locked)
                ->causedBy($user)
                ->event('deleted')
                ->withProperties([
                    'regional_id' => $locked->regional_id,
                    'administration_id' => $locked->administration_id,
                    'year' => $locked->year,
                    'revision' => $locked->revision,
                    'status' => $locked->status,
                    'event_count' => $locked->event_count,
                    'checks' => $locked->checks()->count(),
                    'reason' => $reason !== '' ? $reason : null,
                ])
                ->log('Relatório da agenda excluído');

            $locked->forceFill([
                'deleted_by' => $user->id,
                'deletion_reason' => $reason !== '' ? mb_substr($reason, 0, 500) : null,
            ])->save();
            $locked->delete();
        });
    }

    public function restore(AgendaReport $report, User $user, ?int $activeRegionalId, ?int $activeAdministrationId): void
    {
        $this->assertScope($report, $activeRegionalId, $activeAdministrationId);
        if (! Gate::forUser($user)->allows('restore', $report)) {
            throw new AuthorizationException;
        }

        DB::transaction(function () use ($report, $user) {
            $locked = AgendaReport::onlyTrashed()->whereKey($report->id)->lockForUpdate()->firstOrFail();

            $collision = AgendaReport::query()
                ->forScope((int) $locked->regional_id, (int) $locked->year, $locked->administration_id)
                ->where('revision', $locked->revision)
                ->exists();
            if ($collision) {
                throw ValidationException::withMessages([
                    'restore' => [__('Já existe uma revisão :rev neste caderno. Não dá para restaurar esta.', ['rev' => $locked->label()])],
                ]);
            }

            activity()
                ->performedOn($locked)
                ->causedBy($user)
                ->event('restored')
                ->withProperties([
                    'regional_id' => $locked->regional_id,
                    'administration_id' => $locked->administration_id,
                    'year' => $locked->year,
                    'revision' => $locked->revision,
                    'deleted_by' => $locked->deleted_by,
                    'deleted_at' => $locked->deleted_at?->toIso8601String(),
                    'deletion_reason' => $locked->deletion_reason,
                ])
                ->log('Relatório da agenda restaurado');

            $locked->restore();
            $locked->forceFill(['deleted_by' => null, 'deletion_reason' => null])->save();
        });
    }

    protected function assertScope(AgendaReport $report, ?int $activeRegionalId, ?int $activeAdministrationId): void
    {
        if ($activeRegionalId === null || (int) $activeRegionalId !== (int) $report->regional_id) {
            throw new AuthorizationException;
        }

        if ((int) ($report->administration_id ?? 0) !== (int) ($activeAdministrationId ?? 0)) {
            throw new AuthorizationException;
        }
    }
}
