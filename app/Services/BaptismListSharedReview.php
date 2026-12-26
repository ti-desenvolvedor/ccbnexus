<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\BaptismListShareLink;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Ações no link público para quem entra com login, sempre sobre a revisão que a pessoa viu.
 * Apontar ajuste: qualquer pessoa com o link ativo (visitante informa o nome), em revisão ou já aprovada.
 * Conferir e aprovar: só com permissão e enquanto a revisão está em rascunho.
 */
class BaptismListSharedReview
{
    public const MODE_GUEST = 'guest';

    public const MODE_MEMBER = 'member';

    public function __construct(
        private BaptismListShareLinks $links,
        private BaptismListReportConfirmation $confirmation,
        private OrganizationalContextService $context,
        private BaptismListAnnotations $annotations,
    ) {}

    /**
     * @return array{mode: string, isDraft: bool, checks: int, canCheck: bool, checkedByMe: bool, canApprove: bool, canAnnotate: bool, canResolve: bool, userId: ?int, annotations: list<array<string, mixed>>}
     */
    public function stateFor(BaptismListReport $report, ?User $user): array
    {
        $isDraft = $report->status === BaptismListReport::STATUS_DRAFT;
        $checks = $report->checks()->count();
        $state = [
            'mode' => self::MODE_GUEST,
            'isDraft' => $isDraft,
            'checks' => $checks,
            'canCheck' => false,
            'checkedByMe' => false,
            'canApprove' => false,
            'canAnnotate' => false,
            'canResolve' => false,
            'userId' => $user?->id,
            'annotations' => [],
        ];

        if (! $user) {
            return [
                'canAnnotate' => true,
                'annotations' => $this->annotations->forDisplay($report)
                    ->map(fn (array $note) => ['author' => __('Revisor'), 'author_id' => null, 'resolver' => null] + $note)
                    ->all(),
            ] + $state;
        }

        $gate = Gate::forUser($user);
        $canCheck = $isDraft && $gate->allows('check', $report);

        return [
            'mode' => self::MODE_MEMBER,
            'canCheck' => $canCheck,
            'checkedByMe' => $canCheck && $report->checks()->where('user_id', $user->id)->exists(),
            'canApprove' => $isDraft && $checks > 0 && $gate->allows('approve', $report),
            'canAnnotate' => true,
            'canResolve' => $gate->allows('resolveAnnotations', $report),
            'annotations' => $this->annotations->forDisplay($report)->all(),
        ] + $state;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function annotate(BaptismListShareLink $link, int $reportId, ?User $user, array $input, ?string $ip = null): void
    {
        $this->annotations->create($this->shownReport($link, $reportId), $user, $input, $ip);
    }

    public function resolveAnnotation(BaptismListShareLink $link, int $reportId, int $annotationId, User $user, bool $resolved): void
    {
        $this->annotations->setResolved($this->shownReport($link, $reportId), $annotationId, $user, $resolved);
    }

    public function removeAnnotation(BaptismListShareLink $link, int $reportId, int $annotationId, User $user): void
    {
        $this->annotations->remove($this->shownReport($link, $reportId), $annotationId, $user);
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

    protected function shownReport(BaptismListShareLink $link, int $reportId): BaptismListReport
    {
        $report = $this->links->reportFor($link);
        if (! $report || (int) $report->id !== $reportId) {
            throw ValidationException::withMessages(['review' => [__('A lista mudou desde que você abriu. Veja a revisão atual e confira de novo.')]]);
        }

        return $report;
    }

    protected function reviewedReport(BaptismListShareLink $link, int $reportId): BaptismListReport
    {
        $report = $this->shownReport($link, $reportId);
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
