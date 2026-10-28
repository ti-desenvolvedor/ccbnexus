<?php

namespace App\Livewire\Users;

use App\Models\Administration;
use App\Models\EventType;
use App\Models\ScopedRoleAssignment;
use App\Models\User;
use App\Services\ScopedAccessService;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class ScopedAccessAssignmentManager extends Component
{
    public User $user;

    public ?int $role_id = null;

    public ?int $regional_id = null;

    public ?int $administration_id = null;

    /** @var list<int> */
    public array $event_type_ids = [];

    public function mount(User $user): void
    {
        $this->authorizeManage();
        $this->user = $user;
        $this->regional_id = $user->organizationalRegionalId();
    }

    public function save(ScopedAccessService $scoped): void
    {
        $this->authorizeManage();
        $data = $this->validate([
            'role_id' => ['nullable', 'exists:roles,id'],
            'regional_id' => ['required', 'exists:regionals,id'],
            'administration_id' => ['nullable', 'exists:administrations,id'],
            'event_type_ids' => ['array'],
            'event_type_ids.*' => ['integer', 'exists:event_types,id'],
        ]);

        if ($data['administration_id']) {
            $admin = Administration::query()->findOrFail($data['administration_id']);
            if ((int) $admin->regional_id !== (int) $data['regional_id']) {
                $this->addError('administration_id', __('Administração fora da regional.'));

                return;
            }
        }

        $assignment = ScopedRoleAssignment::query()->create([
            'user_id' => $this->user->id,
            'role_id' => $data['role_id'] ?: null,
            'regional_id' => (int) $data['regional_id'],
            'administration_id' => $data['administration_id'] ?: null,
        ]);
        $assignment->eventTypes()->sync($data['event_type_ids'] ?? []);

        if ($data['role_id']) {
            $role = Role::query()->find($data['role_id']);
            if ($role && ! $this->user->hasRole($role->name)) {
                $this->user->assignRole($role->name);
            }
        }

        $this->reset(['administration_id', 'event_type_ids']);
        session()->flash('status', __('Atribuição de acesso guardada.'));
    }

    public function deleteAssignment(int $id): void
    {
        $this->authorizeManage();
        ScopedRoleAssignment::query()
            ->where('user_id', $this->user->id)
            ->whereKey($id)
            ->firstOrFail()
            ->delete();
        session()->flash('status', __('Atribuição removida.'));
    }

    public function backfill(ScopedAccessService $scoped): void
    {
        $this->authorizeManage();
        $scoped->backfillFromUserHome($this->user);
        session()->flash('status', __('Backfill a partir da home do utilizador.'));
    }

    protected function authorizeManage(): void
    {
        $auth = auth()->user();
        abort_unless($auth && ($auth->isSuperAdmin() || $auth->can('gerenciar_usuarios')), 403);
    }

    public function render()
    {
        $admins = $this->regional_id
            ? Administration::query()->where('regional_id', $this->regional_id)->where('is_active', true)->orderBy('name')->get()
            : collect();

        return view('livewire.users.scoped-access-assignment-manager', [
            'assignments' => $this->user->scopedRoleAssignments()->with(['role', 'regional', 'administration', 'eventTypes'])->get(),
            'roles' => Role::query()->where('guard_name', 'web')->orderBy('name')->get(),
            'regionals' => \App\Models\Regional::query()->where('is_active', true)->orderBy('name')->get(),
            'administrations' => $admins,
            'eventTypes' => EventType::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }
}
