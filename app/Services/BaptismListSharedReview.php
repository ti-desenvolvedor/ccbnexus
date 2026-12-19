<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\BaptismListShareLink;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Conferir e aprovar a partir do link público, para quem entra com login.
 * Só vale enquanto a revisão está em rascunho e só sobre a revisão que a pessoa viu.
 */
class BaptismListSharedReview
{
    public const MODE_CLOSED = 'closed';

    public const MODE_GUEST = 'guest';

    public const MODE_FORBIDDEN = 'forbidden';

    public const MODE_REVIEWER = 'reviewer';

    public function __construct(
        private BaptismListShareLinks $links,
        private BaptismListReportConfirmation $confirmation,
        private OrganizationalContextService $context,
    ) {}

    /**
     * @return array{mode: string, checks: int, checkedByMe: bool, canApprove: bool}
     */
    public function stateFor(BaptismListReport $report, ?User $user): array
    {
        $checks = $report->checks()->count();
        $state = ['mode' => self::MODE_CLOSED, 'checks' => $checks, 'checkedByMe' => false, 'canApprove' => false];

        if ($report->status !== BaptismListReport::STATUS_DRAFT) {
            return $state;
        }
        if (! $user) {
            return ['mode' => self::MODE_GUEST] + $state;
        }
        if (! Gate::forUser($user)->allows('check', $report)) {
            return ['mode' => self::MODE_FORBIDDEN] + $state;
        }

        return [
            'mode' => self::MODE_REVIEWER,
            'checks' => $checks,
            'checkedByMe' => $report->checks()->where('user_id', $user->id)->exists(),
            'canApprove' => $checks > 0 && Gate::forUser($user)->allows('approve', $report),
        ];
    }

    public function check(BaptismListShareLink $link, int $reportId, User $user): BaptismListReport
    {
        $report = $this->reviewedReport($link, $reportId);
        if (! Gate::forUser($user)->allows('check', $report)) {
            throw new AuthorizationException;
        }

        return $this->confirmation->check($report, $user, $this->useReportContext($user, $report));
    }

    public function approve(BaptismListShareLink $link, int $reportId, User $user): BaptismListReport
    {
        $report = $this->reviewedReport($link, $reportId);
        if (! Gate::forUser($user)->allows('approve', $report)) {
            throw new AuthorizationException;
        }

        return $this->confirmation->approve($report, $user, $this->useReportContext($user, $report));
    }

    protected function reviewedReport(BaptismListShareLink $link, int $reportId): BaptismListReport
    {
        $report = $this->links->reportFor($link);
        if (! $report || (int) $report->id !== $reportId) {
            throw ValidationException::withMessages(['review' => [__('A lista mudou desde que você abriu. Veja a revisão atual e confira de novo.')]]);
        }
        if ($report->status !== BaptismListReport::STATUS_DRAFT) {
            throw ValidationException::withMessages(['review' => [__('Esta revisão já não está em revisão.')]]);
        }

        return $report;
    }

    protected function useReportContext(User $user, BaptismListReport $report): int
    {
        $regionalId = (int) $report->regional_id;
        if ((int) $this->context->activeRegionalId() !== $regionalId) {
            if (! $this->context->userMayUseContext($user, $regionalId, null, null)) {
                throw new AuthorizationException;
            }
            $this->context->setActive($regionalId, null, null);
        }

        return $regionalId;
    }
}
