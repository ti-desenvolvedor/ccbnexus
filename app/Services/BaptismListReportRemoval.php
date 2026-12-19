<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BaptismListReportRemoval
{
    public function delete(BaptismListReport $report, User $user, string $reason, ?int $activeRegionalId): void
    {
        if ($activeRegionalId === null || (int) $activeRegionalId !== (int) $report->regional_id) {
            throw new AuthorizationException;
        }
        if (! $user->can('delete', $report)) {
            throw new AuthorizationException;
        }

        $reason = trim($reason);

        DB::transaction(function () use ($report, $user, $reason) {
            $locked = BaptismListReport::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === BaptismListReport::STATUS_READY) {
                $length = mb_strlen($reason);
                if ($length < 8 || $length > 500) {
                    throw ValidationException::withMessages([
                        'deletion_reason' => [__('Diga por que a lista validada vai ser excluída.')],
                    ]);
                }
            }

            activity()
                ->performedOn($locked)
                ->causedBy($user)
                ->event('deleted')
                ->withProperties([
                    'regional_id' => $locked->regional_id,
                    'issue_date' => $locked->issue_date->toDateString(),
                    'revision' => $locked->revision,
                    'status' => $locked->status,
                    'items' => $locked->items()->count(),
                    'checks' => $locked->checks()->count(),
                    'reason' => $reason !== '' ? $reason : null,
                ])
                ->log('Lista de batismos excluída');

            $locked->disableLogging();
            $locked->forceFill([
                'deleted_by' => $user->id,
                'deletion_reason' => $reason !== '' ? mb_substr($reason, 0, 500) : null,
            ])->save();
            $locked->delete();
        });
    }

    public function restore(BaptismListReport $report, User $user, ?int $activeRegionalId): void
    {
        if ($activeRegionalId === null || (int) $activeRegionalId !== (int) $report->regional_id) {
            throw new AuthorizationException;
        }
        if (! $user->can('restore', $report)) {
            throw new AuthorizationException;
        }

        DB::transaction(function () use ($report, $user) {
            $locked = BaptismListReport::onlyTrashed()->whereKey($report->id)->lockForUpdate()->firstOrFail();

            activity()
                ->performedOn($locked)
                ->causedBy($user)
                ->event('restored')
                ->withProperties([
                    'regional_id' => $locked->regional_id,
                    'issue_date' => $locked->issue_date->toDateString(),
                    'revision' => $locked->revision,
                    'deleted_by' => $locked->deleted_by,
                    'deleted_at' => $locked->deleted_at?->toIso8601String(),
                    'deletion_reason' => $locked->deletion_reason,
                ])
                ->log('Lista de batismos restaurada');

            $locked->disableLogging();
            $locked->restore();
            $locked->forceFill(['deleted_by' => null, 'deletion_reason' => null])->save();
        });
    }
}
