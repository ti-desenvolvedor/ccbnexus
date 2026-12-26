<?php

namespace App\Livewire\Secretaria;

use App\Models\BaptismListReport;
use App\Models\BaptismListReportItem;
use App\Models\Regional;
use App\Models\RegionalNotice;
use App\Models\RegionalScheduleChange;
use App\Models\RegionalSpecialCollection;
use App\Models\User;
use App\Policies\BaptismListReportPolicy;
use App\Services\BaptismListAddedSections;
use App\Services\BaptismListAnnotations;
use App\Services\BaptismListApprovalRequester;
use App\Services\BaptismListClosingNote;
use App\Services\BaptismListDocumentBlocks;
use App\Services\BaptismListGrouping;
use App\Services\BaptismListPageBreaks;
use App\Services\BaptismListPastDates;
use App\Services\BaptismListPdfAdjustments;
use App\Services\BaptismListReportBuilder;
use App\Services\BaptismListReportConfirmation;
use App\Services\BaptismListReportRemoval;
use App\Services\BaptismListSectionModels;
use App\Services\BaptismListSectionOrder;
use App\Services\BaptismListSections;
use App\Services\BaptismListSectionVisibility;
use App\Services\BaptismListShareLinks;
use App\Services\BaptismListSheetPreview;
use App\Services\OrganizationalContextService;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;
use Livewire\Component;

class BaptismListReportPage extends Component
{
    use AuthorizesRequests;

    public string $issue_date = '';

    public ?int $reportId = null;

    public string $screen = 'listagem';

    public string $rejection_reason = '';

    public string $deletion_reason = '';

    public string $periodSection = '';

    /** @var array<string, array{from: string, to: string}> */
    public array $sectionFilters = [];

    public bool $refreshPeriods = false;

    /** @var list<array{id: int, name: string, email: string, can_approve: bool}> */
    #[Locked]
    public array $approvalCandidates = [];

    /** @var list<string> */
    public array $approvalRecipients = [];

    public string $approvalNote = '';

    public bool $editingClosingNote = false;

    public string $closingNote = '';

    public ?string $editingDescriptionKey = null;

    public string $sectionDescription = '';

    public string $newSectionTypeId = '';

    public string $newCategoryName = '';

    /** Secção que a folha ao lado deve mostrar depois do último ajuste. */
    public ?string $previewFocus = null;

    public int $previewTick = 0;

    #[Session]
    public bool $sheetPreview = true;

    public function mount(OrganizationalContextService $context): void
    {
        abort_unless(
            auth()->user()?->isSuperAdmin() || auth()->user()?->can('visualizar_relatorios'),
            403
        );
        $this->issue_date = now()->toDateString();
        $this->resetSectionFiltersToDefaults();

        $linked = (int) request()->query('lista', 0);
        if ($linked > 0 && $this->openLinkedReport($linked, $context)) {
            return;
        }

        $this->syncReportToActiveRegional($context);
    }

    /**
     * Abre a revisão vinda do link do e-mail, trocando o contexto só para uma regional que a pessoa pode usar.
     */
    protected function openLinkedReport(int $reportId, OrganizationalContextService $context): bool
    {
        $user = auth()->user();
        $report = BaptismListReport::query()->with('regional')->find($reportId);
        if (! $report || ! $user->can('view', $report)) {
            session()->flash('status', __('Esta lista não está disponível para você.'));

            return false;
        }

        if ((int) $context->activeRegionalId() !== (int) $report->regional_id) {
            if (! $context->userMayUseContext($user, (int) $report->regional_id, null, null)) {
                return false;
            }
            $context->setActive((int) $report->regional_id, null, null);
            session()->flash('status', __('Contexto trocado para :regional para abrir a lista.', ['regional' => $report->regional?->name]));
        }

        $this->reportId = $report->id;
        $this->issue_date = $report->issue_date->toDateString();
        $this->syncSectionFiltersFromReport($report);

        return true;
    }

    public function openApprovalRequest(BaptismListApprovalRequester $requester): void
    {
        $report = $this->currentReport();
        abort_unless($report, 404);
        $this->authorize('requestApproval', $report);

        $eligible = $requester->eligibleRecipients($report, auth()->user());
        $this->approvalCandidates = $eligible['approvers']
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'email' => self::maskEmail($u->email), 'can_approve' => true])
            ->concat($eligible['verifiers']->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'email' => self::maskEmail($u->email), 'can_approve' => false]))
            ->values()
            ->all();
        $this->approvalRecipients = $eligible['approvers']->pluck('id')->map(fn ($id) => (string) $id)->all();
        $this->approvalNote = '';
        $this->resetValidation(['approvalRecipients', 'approvalNote']);
        $this->dispatch('open-modal', 'baptism-request');
    }

    public function sendApprovalRequest(BaptismListApprovalRequester $requester, OrganizationalContextService $context): void
    {
        $report = $this->currentReport();
        abort_unless($report, 404);
        $this->authorize('requestApproval', $report);

        $result = $requester->send($report, auth()->user(), $this->approvalRecipients, $this->approvalNote, $context->activeRegionalId());

        $this->approvalNote = '';
        $this->dispatch('baptism-request-sent');
        if ($result['failed'] > 0) {
            $this->dispatch('nexus-toast', message: __(':sent enviado(s), :failed com falha no e-mail. A mensagem ficou na caixa do sistema.', $result), tone: 'warning');

            return;
        }
        $this->dispatch('nexus-toast', message: trans_choice('{1} Pedido enviado para 1 pessoa.|[2,*] Pedido enviado para :count pessoas.', $result['sent'], ['count' => $result['sent']]), tone: 'success');
    }

    public function setAnnotationResolved(int $annotationId, bool $resolved, BaptismListAnnotations $annotations): void
    {
        $report = $this->currentReport();
        abort_unless($report, 404);
        $owner = $annotations->findForIssue($report, $annotationId)->report;
        $this->authorize('resolveAnnotations', $owner);

        $annotations->setResolved($owner, $annotationId, auth()->user(), $resolved);
        $this->dispatch('nexus-toast', message: $resolved ? __('Ajuste marcado como resolvido.') : __('Ajuste reaberto.'), tone: 'success');
    }

    public function createShareLink(string $kind, BaptismListShareLinks $links, OrganizationalContextService $context, ?int $days = null): void
    {
        $report = $this->currentReport();
        abort_unless($report, 404);
        $this->authorize('share', $report);
        $this->resetValidation('shareLink');

        $links->create($report, auth()->user(), $kind, $context->activeRegionalId(), $days);
        $this->dispatch('nexus-toast', message: __('Link criado. Copie e envie para quem vai revisar.'), tone: 'success');
    }

    public function renewShareLink(int $linkId, BaptismListShareLinks $links, OrganizationalContextService $context, ?int $days = null): void
    {
        $report = $this->currentReport();
        abort_unless($report, 404);
        $this->authorize('share', $report);

        $link = $links->renew($report, $linkId, auth()->user(), $context->activeRegionalId(), $days);
        $this->dispatch('nexus-toast', message: __('Link renovado até :at.', [
            'at' => $link->expires_at->timezone(BaptismListDocumentBlocks::DISPLAY_TIMEZONE)->format('d/m/Y H:i'),
        ]), tone: 'success');
    }

    public function revokeShareLink(int $linkId, BaptismListShareLinks $links, OrganizationalContextService $context): void
    {
        $report = $this->currentReport();
        abort_unless($report, 404);
        $this->authorize('share', $report);

        $links->revoke($report, $linkId, auth()->user(), $context->activeRegionalId());
        $this->dispatch('baptism-share-revoked');
        $this->dispatch('nexus-toast', message: __('Link revogado. Quem tiver o endereço já não consegue abrir.'), tone: 'success');
    }

    private static function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 2).str_repeat('•', max(1, min(6, mb_strlen($local) - 2))).'@'.$domain;
    }

    #[On('nexus-context-updated')]
    public function onContextUpdated(mixed $payload = null): void
    {
        $this->syncReportToActiveRegional(app(OrganizationalContextService::class));
    }

    protected function syncReportToActiveRegional(OrganizationalContextService $context): void
    {
        $rid = $context->activeRegionalId();
        if (! $rid) {
            $this->reportId = null;

            return;
        }

        $current = $this->currentReport();
        if ($current && (int) $current->regional_id === (int) $rid) {
            return;
        }

        $latest = BaptismListReport::query()
            ->where('regional_id', $rid)
            ->orderByDesc('issue_date')
            ->orderByDesc('revision')
            ->first();

        if ($latest) {
            $this->reportId = $latest->id;
            $this->issue_date = $latest->issue_date->toDateString();
            $this->syncSectionFiltersFromReport($latest);

            return;
        }

        $this->resetSectionFiltersToDefaults();
        $user = auth()->user();
        if (! $user || ! $user->canMaintainSecretaria()) {
            $this->reportId = null;

            return;
        }

        $report = app(BaptismListReportBuilder::class)->generateOrSync(
            $rid,
            Carbon::parse($this->issue_date ?: now()->toDateString()),
            $user,
            false,
            $this->sectionFilters,
        );
        $this->reportId = $report->id;
        $this->syncSectionFiltersFromReport($report);
    }

    public function updatedIssueDate(mixed $value = null, mixed $key = null): void
    {
        $this->resetSectionFiltersToDefaults();
    }

    public function setScreen(string $screen): void
    {
        if (in_array($screen, ['listagem', 'visualizacao', 'versoes'], true)) {
            $this->screen = $screen;
        }
    }

    public function selectRevision(int $reportId, OrganizationalContextService $context): void
    {
        $report = BaptismListReport::query()->findOrFail($reportId);
        $this->authorizeReport($report);
        $rid = $context->activeRegionalId();
        abort_unless($rid && (int) $report->regional_id === (int) $rid, 403);
        $this->reportId = $report->id;
        $this->issue_date = $report->issue_date->toDateString();
        $this->syncSectionFiltersFromReport($report);
        $this->screen = 'listagem';
    }

    public function deleteReport(int $reportId, BaptismListReportRemoval $removal, OrganizationalContextService $context): void
    {
        $report = BaptismListReport::query()->findOrFail($reportId);
        $this->authorize('delete', $report);
        abort_unless((int) $report->regional_id === (int) $context->activeRegionalId(), 403);
        $this->resetValidation('deletion_reason');

        $label = $report->issue_date->format('d/m/Y').' · R'.sprintf('%02d', $report->revision);
        $removal->delete($report, auth()->user(), $this->deletion_reason, $context->activeRegionalId());

        if ((int) $this->reportId === (int) $report->id) {
            $latest = BaptismListReport::query()
                ->where('regional_id', $report->regional_id)
                ->orderByDesc('issue_date')
                ->orderByDesc('revision')
                ->first();
            $this->reportId = $latest?->id;
            if ($latest) {
                $this->issue_date = $latest->issue_date->toDateString();
                $this->syncSectionFiltersFromReport($latest);
            }
        }

        $this->deletion_reason = '';
        $this->dispatch('baptism-deleted');
        $this->dispatch('nexus-toast', message: __('Lista :label excluída. Pode ser restaurada em Listas excluídas.', ['label' => $label]), tone: 'success');
    }

    public function restoreReport(int $reportId, BaptismListReportRemoval $removal, OrganizationalContextService $context): void
    {
        $report = BaptismListReport::onlyTrashed()->findOrFail($reportId);
        $this->authorize('restore', $report);
        abort_unless((int) $report->regional_id === (int) $context->activeRegionalId(), 403);

        $removal->restore($report, auth()->user(), $context->activeRegionalId());

        $this->dispatch('baptism-restored');
        $this->dispatch('nexus-toast', message: __('Lista :label restaurada.', [
            'label' => $report->issue_date->format('d/m/Y').' · R'.sprintf('%02d', $report->revision),
        ]), tone: 'success');
    }

    public function generate(BaptismListReportBuilder $builder, OrganizationalContextService $context): void
    {
        abort_unless(auth()->user()?->canMaintainSecretaria(), 403);
        if ($this->refreshPeriods) {
            $this->resetSectionFiltersToDefaults();
        }
        $this->refreshPeriods = false;
        $this->runGenerate($builder, $context, false);
    }

    public function generateNewRevision(BaptismListReportBuilder $builder, OrganizationalContextService $context): void
    {
        $this->runGenerate($builder, $context, true);
    }

    public function applySectionFilter(string $sectionKey, BaptismListReportBuilder $builder, OrganizationalContextService $context): void
    {
        abort_unless(auth()->user()?->canMaintainSecretaria(), 403);
        $this->validate([
            "sectionFilters.{$sectionKey}.from" => ['required', 'date'],
            "sectionFilters.{$sectionKey}.to" => ['required', 'date', 'after_or_equal:sectionFilters.'.$sectionKey.'.from'],
        ]);
        $this->runGenerate($builder, $context, false);
    }

    public function confirmApplySection(BaptismListReportBuilder $builder, OrganizationalContextService $context): void
    {
        if ($this->periodSection === '') {
            return;
        }

        $this->applySectionFilter($this->periodSection, $builder, $context);
    }

    public function resetSectionFilters(BaptismListReportBuilder $builder, OrganizationalContextService $context): void
    {
        $this->resetSectionFiltersToDefaults();
        $this->runGenerate($builder, $context, false);
    }

    protected function runGenerate(BaptismListReportBuilder $builder, OrganizationalContextService $context, bool $newRevision): void
    {
        $user = auth()->user();
        abort_unless($user?->canMaintainSecretaria(), 403);
        $rid = $context->activeRegionalId();
        if (! $rid) {
            session()->flash('status', __('Selecione uma regional ativa no filtro de contexto.'));

            return;
        }
        $this->validate(['issue_date' => ['required', 'date']]);
        $report = $builder->generateOrSync(
            $rid,
            Carbon::parse($this->issue_date),
            auth()->user(),
            $newRevision,
            $this->sectionFilters,
        );
        $this->reportId = $report->id;
        $this->syncSectionFiltersFromReport($report);
        session()->flash('status', __('Lista gerada (R'.$report->revision.').'));
    }

    public function toggleCheck(BaptismListReportConfirmation $confirmation, OrganizationalContextService $context): void
    {
        $report = $this->currentReport();
        abort_unless($report, 404);
        $this->authorize('check', $report);
        $user = auth()->user();
        $already = $report->checks->contains(fn ($check) => (int) $check->user_id === (int) $user->id);
        if ($already) {
            $confirmation->uncheck($report, $user, $context->activeRegionalId());
            session()->flash('status', __('Sua verificação foi retirada.'));

            return;
        }

        $confirmation->check($report, $user, $context->activeRegionalId());
        session()->flash('status', __('Lista marcada como verificada.'));
    }

    public function approvePublication(BaptismListReportConfirmation $confirmation, OrganizationalContextService $context): void
    {
        $report = $this->currentReport();
        abort_unless($report, 404);
        $this->authorize('approve', $report);
        $confirmation->approve(
            $report,
            auth()->user(),
            $context->activeRegionalId(),
        );
        session()->flash('status', __('Publicação aprovada.'));
    }

    public function rejectPublication(BaptismListReportConfirmation $confirmation, OrganizationalContextService $context): void
    {
        $report = $this->currentReport();
        abort_unless($report, 404);
        $this->authorize('reject', $report);
        $confirmation->reject(
            $report,
            auth()->user(),
            $this->rejection_reason,
            $context->activeRegionalId(),
        );
        $this->rejection_reason = '';
        $this->dispatch('baptism-rejected');
        session()->flash('status', __('Lista reprovada. O ajuste ficou registrado.'));
    }

    public function toggleItem(int $itemId): void
    {
        abort_unless(auth()->user()?->canMaintainSecretaria(), 403);
        $item = BaptismListReportItem::query()->findOrFail($itemId);
        abort_unless($item->report, 404);
        $this->authorizeReport($item->report);
        $item->update(['is_visible' => ! $item->is_visible]);
        $this->focusPreview((string) $item->section_key);
    }

    public function hideSection(string $sectionKey, BaptismListSectionVisibility $visibility): void
    {
        $report = $this->maintainableReport();
        if ($report) {
            $visibility->hide($report, [$sectionKey]);
            $this->focusPreview($sectionKey);
        }
    }

    public function showSection(string $sectionKey, BaptismListSectionVisibility $visibility): void
    {
        $report = $this->maintainableReport();
        if ($report) {
            $visibility->show($report, [$sectionKey]);
            $this->focusPreview($sectionKey);
        }
    }

    public function moveSection(string $sectionKey, string $direction, BaptismListSectionOrder $order): void
    {
        $report = $this->maintainableReport();
        if ($report) {
            $order->move($report, $sectionKey, $direction, auth()->user(), $this->shownBlockKeys($report));
            $this->focusPreview($sectionKey);
            $this->dispatch('nexus-toast', message: BaptismListPdfAdjustments::title($sectionKey, $report).': '.($direction === 'up'
                ? __('subiu uma posição.')
                : __('desceu uma posição.')), tone: 'success');
        }
    }

    public function sortSections(string $sectionKey, int $position, BaptismListSectionOrder $order): void
    {
        $report = $this->maintainableReport();
        if ($report) {
            $order->place($report, $sectionKey, $position, $this->shownBlockKeys($report), auth()->user());
            $this->focusPreview($sectionKey);
            $this->dispatch('nexus-toast', message: BaptismListPdfAdjustments::title($sectionKey, $report).': '.__('nova posição salva.'), tone: 'success');
        }
    }

    public function resetSectionOrder(BaptismListSectionOrder $order): void
    {
        $report = $this->maintainableReport();
        if ($report) {
            $order->reset($report, auth()->user());
            $this->dispatch('nexus-toast', message: __('Ordem das secções voltou ao padrão.'), tone: 'success');
        }
    }

    public function addTypeSection(BaptismListAddedSections $sections): void
    {
        $report = $this->maintainableReport();
        if (! $report) {
            return;
        }
        $key = $sections->addType($report, (int) $this->newSectionTypeId, auth()->user());
        $this->afterSectionAdded($report, $key);
    }

    public function createSectionCategory(BaptismListAddedSections $sections): void
    {
        $report = $this->maintainableReport();
        if (! $report) {
            return;
        }
        $key = $sections->createCategory($report, $this->newCategoryName, auth()->user());
        $this->newCategoryName = '';
        $this->afterSectionAdded($report, $key);
    }

    public function removeAddedSection(string $sectionKey, BaptismListAddedSections $sections): void
    {
        $report = $this->maintainableReport();
        if (! $report) {
            return;
        }
        $title = BaptismListSections::title($sectionKey);
        $sections->remove($report, $sectionKey, auth()->user());
        unset($this->sectionFilters[$sectionKey]);
        $this->dispatch('nexus-toast', message: __('Secção :section removida da lista.', ['section' => $title]), tone: 'success');
    }

    protected function afterSectionAdded(BaptismListReport $report, string $key): void
    {
        $this->newSectionTypeId = '';
        $this->resetValidation(['newSectionTypeId', 'newCategoryName']);
        $this->syncSectionFiltersFromReport($report->fresh(['items']));
        $this->focusPreview($key);
        $this->dispatch('nexus-toast', message: __('Secção :section adicionada. Os eventos deste tipo marcados para o boletim entram ao atualizar a lista.', [
            'section' => BaptismListSections::title($key),
        ]), tone: 'success');
    }

    /**
     * @return list<string>
     */
    protected function shownBlockKeys(BaptismListReport $report): array
    {
        return array_column($this->buildDisplayBlocks($this->groupedAllSections($report), $report), 'key');
    }

    public function setPageBreak(string $sectionKey, string $mode, BaptismListPageBreaks $breaks): void
    {
        $report = $this->maintainableReport();
        if ($report) {
            $breaks->set($report, $sectionKey, $mode);
            $this->focusPreview($sectionKey);
            $this->dispatch('nexus-toast', message: BaptismListPdfAdjustments::title($sectionKey, $report).': '.match ($mode) {
                BaptismListPageBreaks::PAGE => __('começa numa nova página.'),
                BaptismListPageBreaks::COLUMN => __('começa numa nova coluna.'),
                default => __('quebra automática.'),
            }, tone: 'success');
        }
    }

    public function setLayout(string $sectionKey, string $mode, BaptismListGrouping $grouping): void
    {
        $report = $this->maintainableReport();
        if ($report) {
            $grouping->set($report, $sectionKey, $mode, auth()->user());
            $this->focusPreview($sectionKey);
            $this->dispatch('nexus-toast', message: BaptismListPdfAdjustments::title($sectionKey, $report).': '.($mode === BaptismListGrouping::GROUPED
                ? __('agrupado no PDF e no Word.')
                : __('desagrupado no PDF e no Word.')), tone: 'success');
        }
    }

    public function setSectionModel(string $sectionKey, string $model, BaptismListSectionModels $models): void
    {
        $report = $this->maintainableReport();
        if ($report) {
            $models->setModel($report, $sectionKey, $model, auth()->user());
            $this->focusPreview($sectionKey);
            $this->dispatch('nexus-toast', message: BaptismListPdfAdjustments::title($sectionKey, $report).': '.__(BaptismListSectionModels::label($model)).'.', tone: 'success');
        }
    }

    public function setSectionMarking(string $sectionKey, bool $marking, BaptismListSectionModels $models): void
    {
        $report = $this->maintainableReport();
        if ($report) {
            $models->setMarking($report, $sectionKey, $marking, auth()->user());
            $this->focusPreview($sectionKey);
            $this->dispatch('nexus-toast', message: BaptismListPdfAdjustments::title($sectionKey, $report).': '.($marking
                ? __('coluna de marcação visível.')
                : __('coluna de marcação oculta.')), tone: 'success');
        }
    }

    public function saveSectionModelDefault(string $sectionKey, BaptismListSectionModels $models): void
    {
        $report = $this->maintainableReport();
        if ($report) {
            $models->saveAsRegionalDefault($report, $sectionKey, auth()->user());
            $this->dispatch('nexus-toast', message: BaptismListPdfAdjustments::title($sectionKey, $report).': '.__('modelo e marcação definidos como padrão. As próximas listas da regional começam assim.'), tone: 'success');
        }
    }

    public function editSectionDescription(string $sectionKey): void
    {
        $report = $this->maintainableReport();
        if ($report && BaptismListSectionModels::accepts($sectionKey)) {
            $items = $report->items->where('section_key', $sectionKey)->where('is_visible', true);
            $this->sectionDescription = (string) BaptismListSectionModels::description($report, $sectionKey, $items);
            $this->editingDescriptionKey = $sectionKey;
            $this->resetValidation('sectionDescription');
        }
    }

    public function cancelSectionDescription(): void
    {
        $this->editingDescriptionKey = null;
        $this->resetValidation('sectionDescription');
    }

    public function saveSectionDescription(BaptismListSectionModels $models): void
    {
        $report = $this->maintainableReport();
        if ($report && $this->editingDescriptionKey !== null) {
            $key = $this->editingDescriptionKey;
            $items = $report->items->where('section_key', $key)->where('is_visible', true);
            $standard = BaptismListSectionModels::description(null, $key, $items);
            $grouped = count(BaptismListSectionModels::audienceGroups(null, $key, $items)) > 1;
            $text = ! $grouped && trim($this->sectionDescription) === trim((string) $standard) ? '' : $this->sectionDescription;
            $models->setDescription($report, $key, $text, auth()->user());
            $this->focusPreview($key);
            $this->editingDescriptionKey = null;
            $this->dispatch('nexus-toast', message: BaptismListPdfAdjustments::title($key, $report).': '.__('descrição salva.'), tone: 'success');
        }
    }

    public function resetPdfAdjustments(BaptismListPdfAdjustments $adjustments): void
    {
        $report = $this->maintainableReport();
        if ($report) {
            $adjustments->reset($report, auth()->user());
            $this->editingClosingNote = false;
            $this->dispatch('nexus-toast', message: __('Ajustes do PDF voltaram ao padrão.'), tone: 'success');
        }
    }

    public function editClosingNote(): void
    {
        $report = $this->maintainableReport();
        if ($report) {
            $this->closingNote = BaptismListClosingNote::text($report);
            $this->editingClosingNote = true;
            $this->resetValidation('closingNote');
        }
    }

    public function cancelClosingNote(): void
    {
        $this->editingClosingNote = false;
        $this->resetValidation('closingNote');
    }

    public function saveClosingNote(BaptismListClosingNote $notes): void
    {
        $report = $this->maintainableReport();
        if ($report) {
            $notes->set($report, $this->closingNote, auth()->user());
            $this->editingClosingNote = false;
            $this->dispatch('nexus-toast', message: __('Texto da coleta única salvo.'), tone: 'success');
        }
    }

    public function restoreClosingNote(BaptismListClosingNote $notes): void
    {
        $report = $this->maintainableReport();
        if ($report) {
            $notes->set($report, '', auth()->user());
            $this->editingClosingNote = false;
            $this->dispatch('nexus-toast', message: __('Texto da coleta única voltou ao padrão.'), tone: 'success');
        }
    }

    protected function maintainableReport(): ?BaptismListReport
    {
        $report = $this->currentReport();
        if (! $report) {
            return null;
        }
        abort_unless(auth()->user()?->canMaintainSecretaria(), 403);
        $this->authorizeReport($report);

        return $report;
    }

    public function hideBras(): void
    {
        $report = $this->currentReport();
        if (! $report) {
            return;
        }
        abort_unless(auth()->user()?->canMaintainSecretaria(), 403);
        $this->authorizeReport($report);
        $hidden = 0;
        foreach ($report->items as $item) {
            $label = (string) ($item->payload['location_label'] ?? '');
            if ($item->is_visible && (str_contains(mb_strtolower($label), 'brás') || str_contains(mb_strtolower($label), 'bras'))) {
                $item->update(['is_visible' => false]);
                $hidden++;
            }
        }
        $this->dispatch('nexus-toast', message: $hidden > 0
            ? trans_choice('{1} 1 item do Brás ocultado.|[2,*] :count itens do Brás ocultados.', $hidden, ['count' => $hidden])
            : __('Nenhum item visível do Brás nesta lista.'), tone: $hidden > 0 ? 'success' : 'info');
    }

    public function render(OrganizationalContextService $context)
    {
        $report = $this->currentReport();
        $builder = app(BaptismListReportBuilder::class);
        $periodHint = '';
        if ($this->issue_date) {
            $issue = Carbon::parse($this->issue_date);
            $longEnd = $builder->periodEndForIssue($issue);
            $shortEnd = $builder->defaultPeriodEndForSection('ensaios', $issue);
            $periodHint = __('Padrão: Batismos/Mocidade/Jovens até :long · demais secções até :short (ajustável por filtro).', [
                'long' => $longEnd->format('d/m/Y'),
                'short' => $shortEnd->format('d/m/Y'),
            ]);
        }

        $grouped = $report ? $this->groupedAllSections($report) : [];
        $regionalId = $context->activeRegionalId();
        $revisions = $regionalId
            ? BaptismListReport::query()
                ->where('regional_id', $regionalId)
                ->orderByDesc('issue_date')
                ->orderByDesc('revision')
                ->withCount('checks')
                ->get()
            : collect();
        $issueDay = $this->issue_date ? Carbon::parse($this->issue_date)->toDateString() : null;
        $generateTarget = $issueDay
            ? $revisions->first(fn (BaptismListReport $r) => $r->issue_date->toDateString() === $issueDay)
            : null;
        $lastRevisionNumber = ($regionalId && $issueDay)
            ? BaptismListReport::withTrashed()
                ->where('regional_id', $regionalId)
                ->whereDate('issue_date', $issueDay)
                ->max('revision')
            : null;
        $canDeleteLists = $regionalId
            && (auth()->user()?->isSuperAdmin() || auth()->user()?->can(BaptismListReportPolicy::PERMISSION_DELETE));
        $deletedRevisions = $canDeleteLists
            ? BaptismListReport::onlyTrashed()
                ->where('regional_id', $regionalId)
                ->with('deleter:id,name')
                ->orderByDesc('deleted_at')
                ->get()
            : collect();
        $pendingItems = $report
            ? $report->items->filter(fn (BaptismListReportItem $item) => ($item->payload['status'] ?? null) === 'pending_approval')->values()
            : collect();
        $visiblePending = $pendingItems->filter(fn (BaptismListReportItem $item) => $item->is_visible)->values();
        $canCheckList = $report
            && $regionalId
            && (int) $report->regional_id === (int) $regionalId
            && in_array($report->status, [BaptismListReport::STATUS_DRAFT, BaptismListReport::STATUS_READY], true)
            && (auth()->user()?->isSuperAdmin() || auth()->user()?->can('visualizar_relatorios'));
        $checkedByMe = $report
            ? $report->checks->contains(fn ($check) => (int) $check->user_id === (int) auth()->id())
            : false;
        $canApprovePublication = $report
            && $report->status === BaptismListReport::STATUS_DRAFT
            && $regionalId
            && (int) $report->regional_id === (int) $regionalId
            && (auth()->user()?->canMaintainSecretaria() ?? false);
        $publication = is_array($report?->meta['publication'] ?? null) ? $report->meta['publication'] : null;
        $approverName = null;
        $approvedAtLabel = null;
        if (is_array($publication) && ! empty($publication['approved_by'])) {
            $approverName = User::query()->whereKey($publication['approved_by'])->value('name');
            if (! empty($publication['approved_at'])) {
                $approvedAtLabel = Carbon::parse($publication['approved_at'])
                    ->timezone(BaptismListDocumentBlocks::DISPLAY_TIMEZONE)
                    ->format('d/m/Y H:i');
            }
        }
        $rejection = is_array($report?->meta['rejection'] ?? null) ? $report->meta['rejection'] : null;
        $rejectionReason = is_array($rejection) ? (string) ($rejection['reason'] ?? '') : '';
        $rejectorName = null;
        $rejectedAtLabel = null;
        if (is_array($rejection) && ! empty($rejection['rejected_by'])) {
            $rejectorName = User::query()->whereKey($rejection['rejected_by'])->value('name');
            if (! empty($rejection['rejected_at'])) {
                $rejectedAtLabel = Carbon::parse($rejection['rejected_at'])
                    ->timezone(BaptismListDocumentBlocks::DISPLAY_TIMEZONE)
                    ->format('d/m/Y H:i');
            }
        }

        $canRequestApproval = $canApprovePublication && auth()->user()->can('requestApproval', $report);
        $lastRequest = collect($report?->meta['approval_requests'] ?? [])->last();
        $lastApprovalRequest = null;
        if (is_array($lastRequest)) {
            $lastApprovalRequest = [
                'by' => User::query()->whereKey($lastRequest['requested_by'] ?? 0)->value('name'),
                'at' => isset($lastRequest['at'])
                    ? Carbon::parse($lastRequest['at'])->timezone(BaptismListDocumentBlocks::DISPLAY_TIMEZONE)->format('d/m/Y H:i')
                    : null,
                'sent' => count($lastRequest['sent_to'] ?? []),
                'failed' => count($lastRequest['failed_to'] ?? []),
            ];
        }

        $staleBulletinCount = ($report && $regionalId)
            ? $this->staleBulletinSourceCount($report, (int) $regionalId)
            : 0;

        $canShare = $report
            && $regionalId
            && (int) $report->regional_id === (int) $regionalId
            && auth()->user()->can('share', $report);
        $shareLinks = $canShare ? app(BaptismListShareLinks::class)->activeFor($report) : collect();
        $approvedRevision = $canShare
            ? BaptismListShareLinks::approvedRevision((int) $report->regional_id, $report->issue_date->toDateString())
            : null;

        $annotationGroups = $report ? app(BaptismListAnnotations::class)->forIssue($report) : collect();

        return view('livewire.secretaria.baptism-list-report-page', [
            'report' => $report,
            'revisions' => $revisions,
            'generateTarget' => $generateTarget,
            'nextRevisionNumber' => $lastRevisionNumber === null ? 0 : (int) $lastRevisionNumber + 1,
            'canDeleteLists' => (bool) $canDeleteLists,
            'deletedRevisions' => $deletedRevisions,
            'issueDateLabel' => $issueDay ? Carbon::parse($issueDay)->format('d/m/Y') : '',
            'pendingItems' => $pendingItems,
            'checks' => $report?->checks ?? collect(),
            'canCheckList' => $canCheckList,
            'checkedByMe' => $checkedByMe,
            'canApprovePublication' => $canApprovePublication,
            'canRequestApproval' => $canRequestApproval,
            'lastApprovalRequest' => $lastApprovalRequest,
            'approverName' => $approverName,
            'approvedAtLabel' => $approvedAtLabel,
            'rejectionReason' => $rejectionReason,
            'rejectorName' => $rejectorName,
            'rejectedAtLabel' => $rejectedAtLabel,
            'confirmationBlocked' => $visiblePending->isNotEmpty(),
            'displayBlocks' => $report ? $this->buildDisplayBlocks($grouped, $report) : [],
            'periodHint' => $periodHint,
            'staleBulletinCount' => $staleBulletinCount,
            'annotationGroups' => $annotationGroups,
            'openAnnotationCount' => $annotationGroups->sum(fn (array $g) => $g['items']->where('resolved', false)->count()),
            'annotationPins' => ($annotationGroups->firstWhere('report_id', $report?->id)['items'] ?? collect())
                ->map(fn (array $n) => ['number' => $n['number'], 'page' => $n['page'], 'x' => $n['x'], 'y' => $n['y'], 'resolved' => $n['resolved'], 'body' => $n['body'], 'author' => $n['author']])
                ->values()
                ->all(),
            'canResolveAnnotations' => $report && auth()->user()->can('resolveAnnotations', $report),
            'canShare' => (bool) $canShare,
            'shareLinks' => $shareLinks,
            'approvedRevision' => $approvedRevision,
            'regional' => $context->activeRegionalId()
                ? Regional::query()->find($context->activeRegionalId())
                : null,
            'hiddenCount' => $report ? $report->items()->where('is_visible', false)->count() : 0,
            'sectionTitles' => BaptismListSections::titles($report),
            'longSections' => BaptismListReportBuilder::LONG_PERIOD_SECTIONS,
            'introListSections' => BaptismListReportBuilder::INTRO_LIST_MEETING_SECTIONS,
            'textSections' => BaptismListReportBuilder::TEXT_SECTIONS,
            'regionalMeetingsKey' => BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY,
            'pageBreaks' => BaptismListPageBreaks::breaks($report),
            'closingNoteText' => BaptismListClosingNote::text($report),
            'closingNoteCustom' => BaptismListClosingNote::isCustom($report),
            'groupedSections' => BaptismListGrouping::sections($report),
            'pdfAdjustments' => BaptismListPdfAdjustments::summary($report),
            'sectionOrderCustom' => BaptismListSections::isCustom($report),
            'sectionModels' => collect(BaptismListSectionModels::sectionKeys($report))
                ->mapWithKeys(fn (string $key) => [$key => BaptismListSectionModels::config($report, $key)])
                ->all(),
            'customPeriodCount' => $this->customPeriodCount(),
            'regionalSectionModels' => $report ? BaptismListSectionModels::regionalDefaults((int) $report->regional_id) : [],
            'groupableSections' => BaptismListGrouping::sectionKeys($report),
            'canMaintain' => auth()->user()?->canMaintainSecretaria() ?? false,
            'addableTypes' => $report && (auth()->user()?->canMaintainSecretaria() ?? false)
                ? app(BaptismListAddedSections::class)->availableTypes($report)
                : collect(),
            'addedSections' => BaptismListSections::addedKeys($report),
            'canCreateCategory' => BaptismListAddedSections::canCreateCategory(auth()->user()),
            'sheetHtml' => $report && ($this->sheetPreview || $this->screen === 'visualizacao')
                ? BaptismListSheetPreview::html($report)
                : null,
        ]);
    }

    public function toggleSheetPreview(): void
    {
        $this->sheetPreview = ! $this->sheetPreview;
    }

    private function focusPreview(string $sectionKey): void
    {
        $this->previewFocus = $sectionKey;
        $this->previewTick++;
    }

    /**
     * Avisos/alterações/coletas do boletim que cabem no período da lista
     * mas ainda não estão materializados nos itens do relatório.
     */
    protected function staleBulletinSourceCount(BaptismListReport $report, int $regionalId): int
    {
        $periodStart = Carbon::parse($report->period_start ?? $report->issue_date)->startOfDay();
        $periodEnd = Carbon::parse($report->period_end ?? $periodStart)->startOfDay();

        $noticeIds = RegionalNotice::query()
            ->where('regional_id', $regionalId)
            ->where('is_active', true)
            ->where(function ($q) use ($periodStart, $periodEnd) {
                $q->where('is_standing', true)
                    ->orWhere(function ($q2) use ($periodStart, $periodEnd) {
                        $q2->whereDate('valid_from', '<=', $periodEnd)
                            ->whereDate('valid_until', '>=', $periodStart);
                    });
            })
            ->pluck('id');

        $changeIds = RegionalScheduleChange::query()
            ->where('regional_id', $regionalId)
            ->where('is_active', true)
            ->whereDate('valid_from', '<=', $periodEnd)
            ->whereDate('valid_until', '>=', $periodStart)
            ->pluck('id');

        $collectionIds = RegionalSpecialCollection::query()
            ->where('regional_id', $regionalId)
            ->where('is_active', true)
            ->whereDate('valid_from', '<=', $periodEnd)
            ->whereDate('valid_until', '>=', $periodStart)
            ->pluck('id');

        $inReport = $report->items
            ->whereIn('source_type', ['notice', 'schedule_change', 'special_collection'])
            ->groupBy('source_type')
            ->map(fn (Collection $items) => $items->pluck('source_id')->filter()->map(fn ($id) => (int) $id)->all());

        $missing = 0;
        foreach ($noticeIds as $id) {
            if (! in_array((int) $id, $inReport->get('notice', []), true)) {
                $missing++;
            }
        }
        foreach ($changeIds as $id) {
            if (! in_array((int) $id, $inReport->get('schedule_change', []), true)) {
                $missing++;
            }
        }
        foreach ($collectionIds as $id) {
            if (! in_array((int) $id, $inReport->get('special_collection', []), true)) {
                $missing++;
            }
        }

        return $missing;
    }

    /**
     * Agrupa organistas/obra/RA/RRM/RGA num único bloco com um filtro.
     *
     * @param  array<string, Collection<int, BaptismListReportItem>>  $grouped
     * @return list<array{type: string, key: string, items: Collection<int, BaptismListReportItem>, hidden: bool}>
     */
    protected function buildDisplayBlocks(array $grouped, BaptismListReport $report): array
    {
        $blocks = [];
        $hiddenSections = BaptismListSectionVisibility::hiddenSections($report);
        $isHidden = static fn (Collection $items, array $keys): bool => $items->where('is_visible', true)->isEmpty()
            && ($items->isNotEmpty() || array_diff($keys, $hiddenSections) === []);

        foreach (BaptismListSections::blocks($report) as $key) {
            if ($key === BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY) {
                $items = collect();
                foreach (BaptismListReportBuilder::regionalBlockSectionKeys() as $nk) {
                    if (isset($grouped[$nk])) {
                        $items = $items->concat($grouped[$nk]);
                    }
                }
                $blocks[] = [
                    'type' => 'regional_meetings',
                    'key' => BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY,
                    'items' => $items->values(),
                    'hidden' => $isHidden($items, BaptismListReportBuilder::regionalBlockSectionKeys()),
                ];

                continue;
            }

            $alwaysShow = in_array($key, BaptismListReportBuilder::TEXT_SECTIONS, true);
            if (isset($grouped[$key]) || isset($this->sectionFilters[$key]) || $alwaysShow) {
                $items = $grouped[$key] ?? collect();
                $blocks[] = [
                    'type' => 'section',
                    'key' => $key,
                    'items' => $items,
                    'hidden' => $isHidden($items, [$key]),
                ];
            }
        }

        return $blocks;
    }

    public function hideRegionalMeetings(BaptismListSectionVisibility $visibility): void
    {
        $report = $this->maintainableReport();
        if ($report) {
            $visibility->hide($report, BaptismListReportBuilder::regionalBlockSectionKeys());
            $this->focusPreview(BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY);
        }
    }

    public function showRegionalMeetings(BaptismListSectionVisibility $visibility): void
    {
        $report = $this->maintainableReport();
        if ($report) {
            $visibility->show($report, BaptismListReportBuilder::regionalBlockSectionKeys());
            $this->focusPreview(BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY);
        }
    }

    /**
     * Secções cujo período foi mudado à mão em relação ao padrão da data da lista.
     */
    protected function customPeriodCount(): int
    {
        if (! $this->issue_date) {
            return 0;
        }
        $defaults = app(BaptismListReportBuilder::class)->defaultSectionPeriods(Carbon::parse($this->issue_date));

        return collect($defaults)
            ->filter(function (array $period, string $key) {
                $current = $this->sectionFilters[$key] ?? null;

                return $current !== null
                    && (($current['from'] ?? null) !== $period['from'] || ($current['to'] ?? null) !== $period['to']);
            })
            ->count();
    }

    protected function resetSectionFiltersToDefaults(): void
    {
        if (! $this->issue_date) {
            $this->sectionFilters = [];

            return;
        }
        $this->sectionFilters = app(BaptismListReportBuilder::class)
            ->defaultSectionPeriods(Carbon::parse($this->issue_date));
    }

    protected function syncSectionFiltersFromReport(BaptismListReport $report): void
    {
        $defaults = app(BaptismListReportBuilder::class)
            ->defaultSectionPeriods($report->issue_date->copy());
        $stored = is_array($report->meta['section_periods'] ?? null)
            ? $report->meta['section_periods']
            : [];
        $filters = array_replace($defaults, $stored);
        $builder = app(BaptismListReportBuilder::class);
        foreach (BaptismListSections::typeKeys($report) as $key) {
            $filters[$key] ??= [
                'from' => $report->issue_date->toDateString(),
                'to' => $builder->defaultPeriodEndForSection($key, $report->issue_date->copy())->toDateString(),
            ];
        }
        $this->sectionFilters = $filters;
    }

    protected function currentReport(): ?BaptismListReport
    {
        $report = $this->reportId ? BaptismListReport::query()->find($this->reportId) : null;
        if (! $report) {
            return null;
        }
        app(BaptismListPastDates::class)->prune($report);

        return $report->load(['items', 'regional', 'checks.user']);
    }

    protected function authorizeReport(BaptismListReport $report): void
    {
        $user = auth()->user();
        if ($user->isSuperAdmin()) {
            return;
        }
        abort_unless(in_array($report->regional_id, $user->accessibleRegionalIds(), true), 403);
    }

    /**
     * @return array<string, Collection<int, BaptismListReportItem>>
     */
    protected function groupedAllSections(BaptismListReport $report): array
    {
        $grouped = $report->items->groupBy('section_key');
        $ordered = [];
        foreach (BaptismListSections::sectionKeys($report) as $key) {
            if ($grouped->has($key)) {
                $ordered[$key] = $grouped->get($key);
            }
        }
        foreach ($grouped as $key => $items) {
            if (! isset($ordered[$key])) {
                $ordered[$key] = $items;
            }
        }

        return $ordered;
    }
}
