<?php

namespace App\Livewire\Secretaria;

use App\Models\Administration;
use App\Models\AgendaReport;
use App\Models\EventType;
use App\Models\Regional;
use App\Policies\AgendaReportPolicy;
use App\Services\Agenda\AgendaReportBuilder;
use App\Services\Agenda\AgendaReportRemoval;
use App\Services\Agenda\AgendaReportReview;
use App\Services\Agenda\AgendaReportSettings;
use App\Services\Agenda\AgendaReportShareLinks;
use App\Services\Agenda\AgendaYearBook;
use App\Services\OrganizationalContextService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

class AgendaReportPage extends Component
{
    use AuthorizesRequests;

    #[Url(as: 'ano')]
    public int|string $year = 0;

    public ?int $reportId = null;

    /** @var array<string, mixed> */
    public array $settings = [];

    public string $rejectionReason = '';

    public string $deletion_reason = '';

    public bool $pickingEvents = false;

    public function mount(OrganizationalContextService $context, AgendaReportSettings $settings): void
    {
        abort_unless(auth()->user()?->isSuperAdmin() || auth()->user()?->can('visualizar_relatorios'), 403);

        $this->normalizeYear();
        $this->loadDefaults($context, $settings);
        $this->selectLatest($context);
    }

    public function updatedYear(): void
    {
        $this->normalizeYear();
        $this->settings['excluded_events'] = [];
        $this->selectLatest(app(OrganizationalContextService::class));
    }

    #[On('nexus-context-updated')]
    public function onContextUpdated(mixed $payload = null): void
    {
        $context = app(OrganizationalContextService::class);
        $this->pickingEvents = false;
        $this->loadDefaults($context, app(AgendaReportSettings::class));
        $this->selectLatest($context);
    }

    public function setYear(int $year, OrganizationalContextService $context): void
    {
        if (! in_array($year, AgendaReportBuilder::allowedYears(), true)) {
            return;
        }
        $this->year = $year;
        $this->settings['excluded_events'] = [];
        $this->rejectionReason = '';
        $this->deletion_reason = '';
        $this->resetErrorBag();
        $this->selectLatest($context);
    }

    public function selectRevision(int $reportId, OrganizationalContextService $context): void
    {
        $report = AgendaReport::query()->select(AgendaReport::LIGHT_COLUMNS)->find($reportId);
        if (! $report || ! $this->ownedByContext($report, $context) || $report->year !== $this->year) {
            return;
        }
        $this->authorize('view', $report);
        $this->reportId = $report->id;
        $this->rejectionReason = '';
        $this->resetErrorBag();
    }

    public function openEventPicker(OrganizationalContextService $context): void
    {
        abort_unless($this->canGenerate($context), 403);
        $this->pickingEvents = true;
    }

    public function closeEventPicker(): void
    {
        $this->pickingEvents = false;
    }

    public function generate(AgendaReportBuilder $builder, OrganizationalContextService $context): void
    {
        $report = $builder->generate(
            auth()->user(),
            $context->activeRegionalId(),
            $this->year,
            $this->settings,
            $context->activeAdministrationId(),
        );
        $this->reportId = $report->id;
        $this->rejectionReason = '';
        session()->flash('status', __('Revisão :rev gerada.', ['rev' => $report->label()]));
    }

    public function refreshDraft(AgendaReportBuilder $builder, OrganizationalContextService $context): void
    {
        $report = $this->currentReport();
        abort_unless($report, 404);
        $report = $builder->refresh(
            $report,
            auth()->user(),
            $context->activeRegionalId(),
            $this->settings,
            $context->activeAdministrationId(),
        );
        $this->reportId = $report->id;
        $this->rejectionReason = '';
        session()->flash('status', __(':rev atualizada com a agenda de agora. As conferências desta revisão foram apagadas.', ['rev' => $report->label()]));
    }

    public function saveDefault(AgendaReportSettings $settings, OrganizationalContextService $context): void
    {
        [$regional, $administration] = AgendaReportBuilder::owner(auth()->user(), $context->activeRegionalId(), $context->activeAdministrationId());

        $this->settings = $this->formSettings($settings->saveDefault($regional->id, $this->settings, auth()->user(), $administration?->id));
        session()->flash('status', $administration
            ? __('Configuração salva como padrão desta administração.')
            : __('Configuração salva como padrão desta regional.'));
    }

    public function restoreDefault(AgendaReportSettings $settings, OrganizationalContextService $context): void
    {
        $this->loadDefaults($context, $settings);
    }

    public function useRevisionSettings(AgendaReportSettings $settings): void
    {
        $report = $this->currentReport();
        if ($report) {
            $this->settings = $this->formSettings($settings->normalize($report->settings ?? [], $report->administration_id !== null));
        }
    }

    public function toggleCheck(AgendaReportReview $review, OrganizationalContextService $context): void
    {
        $report = $this->currentReport();
        abort_unless($report, 404);
        $review->toggleCheck($report, auth()->user(), $context->activeRegionalId());
    }

    public function approve(AgendaReportReview $review, OrganizationalContextService $context): void
    {
        $report = $this->currentReport();
        abort_unless($report, 404);
        $approved = $review->approve($report, auth()->user(), $context->activeRegionalId());
        session()->flash('status', __('Revisão :rev aprovada.', ['rev' => $approved->label()]));
    }

    public function reject(AgendaReportReview $review, OrganizationalContextService $context): void
    {
        $report = $this->currentReport();
        abort_unless($report, 404);
        $review->reject($report, auth()->user(), $this->rejectionReason, $context->activeRegionalId());
        $this->rejectionReason = '';
        $this->dispatch('agenda-report-rejected');
        session()->flash('status', __('Revisão reprovada. O motivo fica registrado na revisão.'));
    }

    public function createShareLink(string $kind, AgendaReportShareLinks $links, OrganizationalContextService $context): void
    {
        $report = $this->currentReport();
        abort_unless($report, 404);
        $links->create($report, auth()->user(), $kind, $context->activeRegionalId());
    }

    public function renewShareLink(int $linkId, AgendaReportShareLinks $links, OrganizationalContextService $context): void
    {
        $report = $this->currentReport();
        abort_unless($report, 404);
        $links->renew($report, $linkId, auth()->user(), $context->activeRegionalId());
    }

    public function revokeShareLink(int $linkId, AgendaReportShareLinks $links, OrganizationalContextService $context): void
    {
        $report = $this->currentReport();
        abort_unless($report, 404);
        $links->revoke($report, $linkId, auth()->user(), $context->activeRegionalId());
    }

    public function deleteReport(int $reportId, AgendaReportRemoval $removal, OrganizationalContextService $context): void
    {
        $report = AgendaReport::query()->findOrFail($reportId);
        $this->authorize('delete', $report);
        abort_unless($this->ownedByContext($report, $context) && $report->year === $this->year, 403);
        $this->resetValidation('deletion_reason');

        $label = $report->label().' · '.$report->year;
        $removal->delete(
            $report,
            auth()->user(),
            $this->deletion_reason,
            $context->activeRegionalId(),
            $context->activeAdministrationId(),
        );

        if ((int) $this->reportId === (int) $report->id) {
            $this->selectLatest($context);
        }

        $this->deletion_reason = '';
        $this->dispatch('agenda-report-deleted');
        $this->dispatch('nexus-toast', message: __('Revisão :label excluída. Pode ser restaurada em Revisões excluídas.', ['label' => $label]), tone: 'success');
    }

    public function restoreReport(int $reportId, AgendaReportRemoval $removal, OrganizationalContextService $context): void
    {
        $report = AgendaReport::onlyTrashed()->findOrFail($reportId);
        $this->authorize('restore', $report);
        abort_unless($this->ownedByContext($report, $context) && $report->year === $this->year, 403);

        $removal->restore(
            $report,
            auth()->user(),
            $context->activeRegionalId(),
            $context->activeAdministrationId(),
        );

        $this->reportId = $report->id;
        $this->dispatch('agenda-report-restored');
        $this->dispatch('nexus-toast', message: __('Revisão :label restaurada.', [
            'label' => $report->label().' · '.$report->year,
        ]), tone: 'success');
    }

    public function render(OrganizationalContextService $context, AgendaReportShareLinks $links, AgendaReportSettings $normalizer, AgendaYearBook $book)
    {
        $user = auth()->user();
        $regional = $this->activeRegional($context);
        $administration = $regional ? $this->activeAdministration($context) : null;
        $forAdministration = $administration !== null;
        $report = $this->currentReport();
        $report?->load(['checks.user:id,name', 'creator:id,name', 'approver:id,name', 'rejecter:id,name']);

        $revisions = $regional
            ? AgendaReport::query()
                ->forScope($regional->id, $this->year, $administration?->id)
                ->with('creator:id,name')
                ->withCount('checks')
                ->orderByDesc('revision')
                ->get(['id', 'regional_id', 'administration_id', 'year', 'revision', 'status', 'event_count', 'created_by', 'created_at', 'approved_at', 'rejected_at'])
            : collect();
        $approvedRevision = $revisions->first(fn (AgendaReport $rev): bool => $rev->isApproved());
        $canGenerate = $regional && $user->can('generate', [AgendaReport::class, $regional, $administration]);
        $canUpdate = $canGenerate && $report && $report->isDraft();
        $canDeleteRevisions = $regional
            && ($user->isSuperAdmin() || $user->can(AgendaReportPolicy::PERMISSION_DELETE));
        $deletedRevisions = $canDeleteRevisions
            ? AgendaReport::onlyTrashed()
                ->forScope($regional->id, $this->year, $administration?->id)
                ->with('deleter:id,name')
                ->orderByDesc('deleted_at')
                ->get(['id', 'regional_id', 'administration_id', 'year', 'revision', 'status', 'deleted_at', 'deleted_by', 'deletion_reason'])
            : collect();

        $candidates = [];
        if ($this->pickingEvents && $canGenerate) {
            $current = $normalizer->normalize($this->settings, $forAdministration);
            $candidates = $book->candidates(
                user: $user,
                year: $this->year,
                eventTypeId: $current['event_type_id'],
                channel: $current['channel'],
                status: $current['status'],
                scope: $current['scope'],
                administrationId: $administration?->id,
            );
        }

        return view('livewire.secretaria.agenda-report-page', [
            'regional' => $regional,
            'administration' => $administration,
            'report' => $report,
            'revisions' => $revisions,
            'years' => AgendaReportBuilder::allowedYears(),
            'eventTypes' => EventType::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
            'pageOptions' => AgendaReportSettings::PAGES,
            'statusOptions' => AgendaReportSettings::STATUSES,
            'channelOptions' => AgendaReportSettings::CHANNELS,
            'scopeOptions' => AgendaReportSettings::scopes($forAdministration),
            'candidates' => $candidates,
            'canGenerate' => $canGenerate,
            'canUpdate' => $canUpdate,
            'canCheck' => $report && $user->can('check', $report),
            'canApprove' => $report && $user->can('approve', $report),
            'canShare' => $report && $user->can('share', $report),
            'canDeleteRevisions' => (bool) $canDeleteRevisions,
            'deletedRevisions' => $deletedRevisions,
            'checkedByMe' => $report && $report->checks->contains('user_id', $user->id),
            'settingsDiffer' => $report && $normalizer->normalize($this->settings, $forAdministration) != $normalizer->normalize($report->settings ?? [], $forAdministration),
            'approvedRevision' => $approvedRevision,
            'shareLinks' => $regional ? $links->activeFor($regional->id, $this->year, $administration?->id) : collect(),
        ]);
    }

    protected function currentReport(): ?AgendaReport
    {
        if (! $this->reportId) {
            return null;
        }

        $report = AgendaReport::query()->select(AgendaReport::LIGHT_COLUMNS)->find($this->reportId);
        if (! $report
            || ! $this->ownedByContext($report, app(OrganizationalContextService::class))
            || ! auth()->user()->can('view', $report)) {
            return null;
        }

        return $report;
    }

    protected function ownedByContext(AgendaReport $report, OrganizationalContextService $context): bool
    {
        return (int) $report->regional_id === (int) $context->activeRegionalId()
            && (int) $report->administration_id === (int) $context->activeAdministrationId();
    }

    protected function activeRegional(OrganizationalContextService $context): ?Regional
    {
        $id = $context->activeRegionalId();
        $regional = $id ? Regional::query()->find($id) : null;

        return $regional && auth()->user()->can('viewRegional', [AgendaReport::class, $regional]) ? $regional : null;
    }

    protected function activeAdministration(OrganizationalContextService $context): ?Administration
    {
        $id = $context->activeAdministrationId();

        return $id ? Administration::query()->find($id) : null;
    }

    protected function canGenerate(OrganizationalContextService $context): bool
    {
        $regional = $this->activeRegional($context);

        return $regional !== null
            && auth()->user()->can('generate', [AgendaReport::class, $regional, $this->activeAdministration($context)]);
    }

    protected function normalizeYear(): void
    {
        $this->year = is_numeric($this->year) ? (int) $this->year : 0;
        if (! in_array($this->year, AgendaReportBuilder::allowedYears(), true)) {
            // No fim do ano a secretaria já prepara o caderno do ano seguinte.
            $this->year = now()->month >= 11 ? now()->year + 1 : now()->year;
        }
    }

    protected function selectLatest(OrganizationalContextService $context): void
    {
        $regional = $this->activeRegional($context);
        $this->reportId = $regional
            ? AgendaReport::query()
                ->forScope($regional->id, $this->year, $context->activeAdministrationId())
                ->orderByDesc('revision')
                ->value('id')
            : null;
    }

    protected function loadDefaults(OrganizationalContextService $context, AgendaReportSettings $settings): void
    {
        $regional = $this->activeRegional($context);
        $administrationId = $regional ? $context->activeAdministrationId() : null;
        $this->settings = $this->formSettings($regional
            ? $settings->forRegional($regional->id, $administrationId)
            : AgendaReportSettings::defaults());
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    protected function formSettings(array $settings): array
    {
        $settings['event_type_id'] = $settings['event_type_id'] ? (string) $settings['event_type_id'] : '';

        return $settings;
    }
}
