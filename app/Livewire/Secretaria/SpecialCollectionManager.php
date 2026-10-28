<?php

namespace App\Livewire\Secretaria;

use App\Livewire\Concerns\UsesAccountPagination;
use App\Models\RegionalSpecialCollection;
use App\Services\OrganizationalContextService;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class SpecialCollectionManager extends Component
{
    use UsesAccountPagination;
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public string $mode = 'programada';

    public string $title = '';

    public string $body = '';

    public ?string $collection_on = null;

    public string $valid_from = '';

    public string $valid_until = '';

    public ?int $editingId = null;

    public string $search = '';

    public string $modeFilter = '';

    public string $periodFilter = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('editar_evento') || auth()->user()?->can('visualizar_relatorios'), 403);
        $this->resetForm();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingModeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPeriodFilter(): void
    {
        $this->resetPage();
    }

    #[On('nexus-context-updated')]
    public function onContextUpdated(): void
    {
        $this->resetForm();
        $this->resetPage();
    }

    public function save(OrganizationalContextService $context): void
    {
        abort_unless(auth()->user()?->canMaintainSecretaria(), 403);
        $rid = $context->activeRegionalId();
        abort_unless($rid, 403);
        $data = $this->validate([
            'mode' => ['required', 'in:programada,urgente'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'collection_on' => ['nullable', 'date'],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:valid_from'],
        ]);
        $payload = array_merge($data, [
            'regional_id' => $rid,
            'is_active' => true,
        ]);
        if ($this->editingId) {
            RegionalSpecialCollection::query()
                ->where('regional_id', $rid)
                ->whereKey($this->editingId)
                ->firstOrFail()
                ->update($payload);
        } else {
            RegionalSpecialCollection::query()->create($payload);
        }
        $this->resetForm();
        $this->resetPage();
        session()->flash('status', __('Coleta guardada.'));
    }

    public function edit(int $id, OrganizationalContextService $context): void
    {
        abort_unless(auth()->user()?->canMaintainSecretaria(), 403);
        $row = RegionalSpecialCollection::query()
            ->where('regional_id', $context->activeRegionalId())
            ->findOrFail($id);
        $this->editingId = $row->id;
        $this->mode = $row->mode;
        $this->title = $row->title;
        $this->body = $row->body;
        $this->collection_on = $row->collection_on?->toDateString();
        $this->valid_from = $row->valid_from->toDateString();
        $this->valid_until = $row->valid_until->toDateString();
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->mode = 'programada';
        $this->title = '';
        $this->body = '';
        $this->collection_on = null;
        $this->valid_from = now()->toDateString();
        $this->valid_until = now()->addDays(14)->toDateString();
    }

    public function render(OrganizationalContextService $context)
    {
        $rid = $context->activeRegionalId();
        $today = now()->toDateString();
        $query = RegionalSpecialCollection::query()->where('regional_id', $rid ?: 0);

        if ($this->search !== '') {
            $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $this->search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)->orWhere('body', 'like', $term);
            });
        }
        if (in_array($this->modeFilter, ['programada', 'urgente'], true)) {
            $query->where('mode', $this->modeFilter);
        }
        if ($this->periodFilter === 'active') {
            $query->whereDate('valid_from', '<=', $today)->whereDate('valid_until', '>=', $today);
        } elseif ($this->periodFilter === 'upcoming') {
            $query->whereDate('valid_from', '>', $today);
        } elseif ($this->periodFilter === 'past') {
            $query->whereDate('valid_until', '<', $today);
        }

        return view('livewire.secretaria.special-collection-manager', [
            'activeRegionalId' => $rid,
            'rows' => $query->orderByDesc('id')->paginate($this->paginatePerPage()),
        ]);
    }
}
