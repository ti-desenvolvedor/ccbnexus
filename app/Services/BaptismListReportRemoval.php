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
            $locked->delete();
        });
    }
}
