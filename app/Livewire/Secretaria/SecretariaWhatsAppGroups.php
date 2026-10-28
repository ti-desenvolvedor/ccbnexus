<?php

namespace App\Livewire\Secretaria;

use App\Models\WhatsAppGroup;
use App\Services\OrganizationalContextService;
use App\Services\SlugService;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Propriedades públicas (não dados só no render): o Livewire 3 em produção
 * não estava a expor variáveis do return view(...) nesta página.
 */
class SecretariaWhatsAppGroups extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $invite_hint = '';

    public bool $is_active = true;

    public ?int $activeRegionalId = null;

    /** @var list<array{id:int,name:string,invite_hint:?string,is_active:bool}> */
    public array $groupRows = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->canMaintainSecretaria(), 403);
        $this->resetForm();
        $this->refreshList();
    }

    #[On('nexus-context-updated')]
    public function onContextUpdated(): void
    {
        $this->resetForm();
        $this->refreshList();
    }

    public function refreshList(): void
    {
        $rid = app(OrganizationalContextService::class)->activeRegionalId();
        $this->activeRegionalId = $rid;

        if (! $rid) {
            $this->groupRows = [];

            return;
        }

        $this->groupRows = WhatsAppGroup::query()
            ->where('regional_id', $rid)
            ->orderBy('name')
            ->get()
            ->map(static fn (WhatsAppGroup $g): array => [
                'id' => (int) $g->id,
                'name' => (string) $g->name,
                'invite_hint' => $g->invite_hint,
                'is_active' => (bool) $g->is_active,
            ])
            ->values()
            ->all();
    }

    public function save(SlugService $slugs): void
    {
        abort_unless(auth()->user()?->canMaintainSecretaria(), 403);
        $this->refreshList();
        abort_unless($this->activeRegionalId, 403);
        $rid = $this->activeRegionalId;

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'invite_hint' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        if ($this->editingId) {
            $group = WhatsAppGroup::query()
                ->where('regional_id', $rid)
                ->whereKey($this->editingId)
                ->firstOrFail();

            $slug = $group->name === $data['name']
                ? $group->slug
                : $slugs->generate($data['name'], 'whatsapp_groups', ['regional_id' => $rid], $group->id);

            $group->update([
                'name' => $data['name'],
                'slug' => $slug,
                'invite_hint' => $data['invite_hint'] ?: null,
                'is_active' => (bool) $this->is_active,
            ]);
        } else {
            WhatsAppGroup::query()->create([
                'regional_id' => $rid,
                'slug' => $slugs->generate($data['name'], 'whatsapp_groups', ['regional_id' => $rid]),
                'name' => $data['name'],
                'invite_hint' => $data['invite_hint'] ?: null,
                'is_active' => (bool) $this->is_active,
            ]);
        }

        $this->resetForm();
        $this->refreshList();
        session()->flash('status', __('Grupo guardado.'));
    }

    public function edit(int $id): void
    {
        abort_unless(auth()->user()?->canMaintainSecretaria(), 403);
        $this->refreshList();
        abort_unless($this->activeRegionalId, 403);

        $group = WhatsAppGroup::query()
            ->where('regional_id', $this->activeRegionalId)
            ->whereKey($id)
            ->firstOrFail();

        $this->editingId = $group->id;
        $this->name = $group->name;
        $this->invite_hint = (string) ($group->invite_hint ?? '');
        $this->is_active = (bool) $group->is_active;
    }

    public function toggleActive(int $id): void
    {
        abort_unless(auth()->user()?->canMaintainSecretaria(), 403);
        $this->refreshList();
        abort_unless($this->activeRegionalId, 403);

        $group = WhatsAppGroup::query()
            ->where('regional_id', $this->activeRegionalId)
            ->whereKey($id)
            ->firstOrFail();

        $group->update(['is_active' => ! $group->is_active]);
        $this->refreshList();
        session()->flash('status', $group->is_active
            ? __('Grupo reativado.')
            : __('Grupo desativado (deixa de aparecer nos eventos).'));
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()?->canMaintainSecretaria(), 403);
        $this->refreshList();
        abort_unless($this->activeRegionalId, 403);

        $group = WhatsAppGroup::query()
            ->where('regional_id', $this->activeRegionalId)
            ->whereKey($id)
            ->firstOrFail();

        $group->events()->detach();
        $group->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        $this->refreshList();
        session()->flash('status', __('Grupo removido.'));
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->invite_hint = '';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.secretaria.secretaria-whatsapp-groups');
    }
}
