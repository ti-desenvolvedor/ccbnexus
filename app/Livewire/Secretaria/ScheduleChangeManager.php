<?php

namespace App\Livewire\Secretaria;

use App\Livewire\Concerns\UsesAccountPagination;
use App\Models\RegionalScheduleChange;
use App\Services\OrganizationalContextService;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class ScheduleChangeManager extends Component
{
    use UsesAccountPagination;
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public string $title = '';

    public string $body = '';

    public string $change_type = 'horario';

    public string $valid_from = '';

    public string $valid_until = '';

    public ?int $editingId = null;

    public string $search = '';

    public string $typeFilter = '';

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

    public function updatingTypeFilter(): void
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
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'change_type' => ['required', 'in:horario,dia_semana,cancelamento,data,local,outro'],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:valid_from'],
        ]);
        $payload = array_merge($data, [
            'regional_id' => $rid,
            'is_active' => true,
        ]);
        if ($this->editingId) {
            RegionalScheduleChange::query()
                ->where('regional_id', $rid)
                ->whereKey($this->editingId)
                ->firstOrFail()
                ->update($payload);
        } else {
            RegionalScheduleChange::query()->create($payload);
        }
        $this->resetForm();
        $this->resetPage();
        session()->flash('status', __('Alteração guardada.'));
    }

    public function edit(int $id, OrganizationalContextService $context): void
    {
        abort_unless(auth()->user()?->canMaintainSecretaria(), 403);
        $row = RegionalScheduleChange::query()
            ->where('regional_id', $context->activeRegionalId())
            ->findOrFail($id);
        $this->editingId = $row->id;
        $this->title = $row->title;
        $this->body = $row->body;
        $this->change_type = $row->change_type;
        $this->valid_from = $row->valid_from->toDateString();
        $this->valid_until = $row->valid_until->toDateString();
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->title = '';
        $this->body = '';
        $this->change_type = 'horario';
        $this->valid_from = now()->toDateString();
        $this->valid_until = now()->addDays(45)->toDateString();
    }

    public function render(OrganizationalContextService $context)
    {
        $rid = $context->activeRegionalId();
        $today = now()->toDateString();
        $query = RegionalScheduleChange::query()->where('regional_id', $rid ?: 0);

        if ($this->search !== '') {
            $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $this->search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)->orWhere('body', 'like', $term);
            });
        }
        if (in_array($this->typeFilter, ['horario', 'dia_semana', 'cancelamento', 'data', 'local', 'outro'], true)) {
            $query->where('change_type', $this->typeFilter);
        }
        if ($this->periodFilter === 'active') {
            $query->whereDate('valid_from', '<=', $today)->whereDate('valid_until', '>=', $today);
        } elseif ($this->periodFilter === 'upcoming') {
            $query->whereDate('valid_from', '>', $today);
        } elseif ($this->periodFilter === 'past') {
            $query->whereDate('valid_until', '<', $today);
        }

        return view('livewire.secretaria.schedule-change-manager', [
            'activeRegionalId' => $rid,
            'rows' => $query->orderByDesc('id')->paginate($this->paginatePerPage()),
        ]);
    }
}
