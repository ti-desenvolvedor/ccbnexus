<?php

namespace App\Livewire\Secretaria;

use App\Livewire\Concerns\UsesAccountPagination;
use App\Models\RegionalNotice;
use App\Services\OrganizationalContextService;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class RegionalNoticeManager extends Component
{
    use UsesAccountPagination;
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public string $title = '';

    public string $body = '';

    public string $category = 'geral';

    public string $valid_from = '';

    public string $valid_until = '';

    public bool $is_standing = false;

    public int $sort_order = 100;

    public ?int $editingId = null;

    public string $search = '';

    public string $categoryFilter = '';

    public string $kindFilter = '';

    public string $periodFilter = '';

    /** null = aviso regional; preenchido = local da administração */
    public ?int $administration_id = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('editar_evento') || auth()->user()?->can('visualizar_relatorios'), 403);
        $this->resetForm();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingKindFilter(): void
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
            'category' => ['required', 'in:geral,bras,circular'],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:valid_from'],
            'is_standing' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:9999'],
        ]);
        $adminId = $this->administration_id ?: $context->activeAdministrationId();
        $user = auth()->user();
        if ($adminId && $user && ! $user->isSuperAdmin()) {
            $admin = \App\Models\Administration::query()->find($adminId);
            abort_unless($admin && $user->canAccessAdministration($admin), 403);
        }
        // Só-adm: forçar aviso local da sua adm; regional assignment pode gravar regional (null).
        if ($user && ! $user->isSuperAdmin() && $user->scopedRoleAssignments()->exists()) {
            $manageable = app(\App\Services\ScopedAccessService::class)->manageableAdministrationIds($user, $rid);
            $hasRegionalAssignment = $user->scopedRoleAssignments()
                ->where('regional_id', $rid)
                ->whereNull('administration_id')
                ->exists();
            if ($manageable !== [] && ! $hasRegionalAssignment) {
                abort_unless($adminId && in_array((int) $adminId, $manageable, true), 403);
            }
            if (! $hasRegionalAssignment && $manageable !== []) {
                $adminId = (int) ($adminId ?: $manageable[0]);
            }
            if ($hasRegionalAssignment && ! $adminId) {
                $adminId = null;
            }
        }
        $payload = array_merge($data, [
            'regional_id' => $rid,
            'administration_id' => $adminId ?: null,
            'is_active' => true,
            'is_standing' => (bool) $this->is_standing,
            'sort_order' => (int) $this->sort_order,
        ]);
        if ($this->editingId) {
            RegionalNotice::query()->where('regional_id', $rid)->whereKey($this->editingId)->firstOrFail()->update($payload);
        } else {
            $notice = RegionalNotice::query()->create($payload);
            $this->mirrorNoticeToInbox($notice, $user);
        }
        $this->resetForm();
        $this->resetPage();
        session()->flash('status', __('Aviso guardado.'));
    }

    private function mirrorNoticeToInbox(RegionalNotice $notice, ?\App\Models\User $actor): void
    {
        try {
            $recipientIds = \App\Models\User::query()
                ->where('regional_id', $notice->regional_id)
                ->pluck('id')
                ->all();

            if ($recipientIds === []) {
                return;
            }

            app(\App\Services\Messaging\SystemMessageService::class)->publish([
                'kind' => \App\Models\SystemMessage::KIND_NOTICE,
                'subject' => $notice->title,
                'body' => $notice->body,
                'regional_id' => $notice->regional_id,
                'created_by' => $actor?->id,
                'source' => $notice,
                'meta' => ['category' => $notice->category],
                'email_status' => \App\Models\SystemMessageRecipient::STATUS_SKIPPED,
                'whatsapp_status' => \App\Models\SystemMessageRecipient::STATUS_SKIPPED,
            ], $recipientIds);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function edit(int $id, OrganizationalContextService $context): void
    {
        abort_unless(auth()->user()?->canMaintainSecretaria(), 403);
        $n = RegionalNotice::query()->where('regional_id', $context->activeRegionalId())->findOrFail($id);
        $this->editingId = $n->id;
        $this->title = $n->title;
        $this->body = $n->body;
        $this->category = $n->category;
        $this->valid_from = $n->valid_from->toDateString();
        $this->valid_until = $n->valid_until->toDateString();
        $this->is_standing = (bool) $n->is_standing;
        $this->sort_order = (int) $n->sort_order;
        $this->administration_id = $n->administration_id;
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->title = '';
        $this->body = '';
        $this->category = 'geral';
        $this->valid_from = now()->toDateString();
        $this->valid_until = now()->addDays(30)->toDateString();
        $this->is_standing = false;
        $this->sort_order = 100;
        $this->administration_id = null;
    }

    public function render(OrganizationalContextService $context)
    {
        $rid = $context->activeRegionalId();
        $today = now()->toDateString();
        $query = RegionalNotice::query()->where('regional_id', $rid ?: 0);

        if ($this->search !== '') {
            $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $this->search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)->orWhere('body', 'like', $term);
            });
        }
        if (in_array($this->categoryFilter, ['geral', 'bras', 'circular'], true)) {
            $query->where('category', $this->categoryFilter);
        }
        if ($this->kindFilter === 'standing') {
            $query->where('is_standing', true);
        } elseif ($this->kindFilter === 'dated') {
            $query->where('is_standing', false);
        }
        if ($this->periodFilter === 'active') {
            $query->where(function ($q) use ($today) {
                $q->where('is_standing', true)
                    ->orWhere(function ($q2) use ($today) {
                        $q2->whereDate('valid_from', '<=', $today)->whereDate('valid_until', '>=', $today);
                    });
            });
        } elseif ($this->periodFilter === 'upcoming') {
            $query->where('is_standing', false)->whereDate('valid_from', '>', $today);
        } elseif ($this->periodFilter === 'past') {
            $query->where('is_standing', false)->whereDate('valid_until', '<', $today);
        }

        return view('livewire.secretaria.regional-notice-manager', [
            'activeRegionalId' => $rid,
            'notices' => $query
                ->orderByDesc('is_standing')
                ->orderBy('sort_order')
                ->orderByDesc('valid_from')
                ->paginate($this->paginatePerPage()),
        ]);
    }
}
