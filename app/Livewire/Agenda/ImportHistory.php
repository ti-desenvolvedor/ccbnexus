<?php

namespace App\Livewire\Agenda;

use App\Livewire\Concerns\UsesAccountPagination;
use App\Models\ImportBatch;
use App\Services\OrganizationalContextService;
use App\Services\ScopedAccessService;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class ImportHistory extends Component
{
    use UsesAccountPagination;
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public string $statusFilter = '';

    public function mount(): void
    {
        $this->authorize('viewAny', ImportBatch::class);
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    #[On('nexus-context-updated')]
    public function onContextUpdated(): void
    {
        $this->resetPage();
    }

    public function render(OrganizationalContextService $context, ScopedAccessService $scopedAccess)
    {
        $user = auth()->user();
        $rid = $context->activeRegionalId();
        $query = ImportBatch::query()
            ->where('regional_id', $rid ?: 0)
            ->with(['user:id,name', 'confirmer:id,name', 'administration:id,name'])
            ->latest('id');

        if (! $user->isSuperAdmin() && $rid) {
            $manageable = $scopedAccess->manageableAdministrationIds($user, $rid);
            $regionalWide = $scopedAccess->canInScope($user, 'importar_eventos', $rid, null);
            if (! $regionalWide) {
                $query->whereIn('administration_id', $manageable ?: [0]);
            }
        }

        if (in_array($this->statusFilter, ['review', 'completed', 'failed', 'cancelled'], true)) {
            $query->where('status', $this->statusFilter);
        } elseif ($this->statusFilter === 'running') {
            $query->whereIn('status', [ImportBatch::STATUS_UPLOADED, ImportBatch::STATUS_PARSING, ImportBatch::STATUS_APPLYING]);
        }

        return view('livewire.agenda.import-history', [
            'activeRegionalId' => $rid,
            'batches' => $query->paginate($this->paginatePerPage()),
        ]);
    }
}
