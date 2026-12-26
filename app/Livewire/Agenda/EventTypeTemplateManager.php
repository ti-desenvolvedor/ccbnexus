<?php

namespace App\Livewire\Agenda;

use App\Models\Event;
use App\Models\EventType;
use App\Models\EventTypeAudiencePreset;
use App\Models\Location;
use App\Models\Regional;
use App\Services\EventTypeAudiencePresetService;
use App\Services\EventTypeCatalogService;
use App\Support\SimpleRichText;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Component;

class EventTypeTemplateManager extends Component
{
    use AuthorizesRequests;

    public string $search = '';

    public bool $showInactive = true;

    public ?int $editing_id = null;

    public bool $creating = false;

    public string $name = '';

    public string $full_name = '';

    public bool $is_active = true;

    public ?int $sort_order = null;

    public bool $include_on_bulletin = false;

    public bool $whatsapp_enabled = true;

    /** @var list<string> */
    public array $scopes = ['regional'];

    public string $paragraph = '';

    public string $report_layout = 'list_only';

    public bool $confirmingDelete = false;

    public function mount(): void
    {
        abort_unless(EventTypeCatalogService::canManage(auth()->user()), 403);
    }

    public function edit(int $eventTypeId): void
    {
        $type = EventType::query()->with('audiencePreset')->findOrFail($eventTypeId);
        $this->creating = false;
        $this->confirmingDelete = false;
        $this->editing_id = $type->id;
        $this->name = $type->name;
        $this->full_name = (string) $type->full_name;
        $this->is_active = (bool) $type->is_active;
        $this->sort_order = (int) $type->sort_order;
        $this->include_on_bulletin = (bool) ($type->meta['default_include_on_baptism_list'] ?? false);
        $this->whatsapp_enabled = (bool) ($type->meta['default_whatsapp_enabled'] ?? false);
        $this->scopes = $type->allowedScopes();
        $this->paragraph = (string) ($type->audiencePreset?->invitation_paragraph ?? '');
        $this->report_layout = (string) ($type->audiencePreset?->report_layout ?: 'list_only');
        $this->resetValidation();
        $this->dispatch('simple-editor-load', target: 'paragraph', html: $this->paragraph);
    }

    public function startCreate(): void
    {
        $this->creating = true;
        $this->confirmingDelete = false;
        $this->editing_id = null;
        $this->name = '';
        $this->full_name = '';
        $this->is_active = true;
        $this->sort_order = null;
        $this->include_on_bulletin = false;
        $this->whatsapp_enabled = true;
        $this->scopes = ['regional'];
        $this->paragraph = '';
        $this->report_layout = 'narrative';
        $this->resetValidation();
        $this->dispatch('simple-editor-load', target: 'paragraph', html: '');
    }

    public function save(EventTypeCatalogService $catalog, EventTypeAudiencePresetService $presets): void
    {
        $user = auth()->user();
        abort_unless(EventTypeCatalogService::canManage($user), 403);

        $clean = SimpleRichText::sanitize($this->paragraph);
        if ($clean !== $this->paragraph) {
            $this->paragraph = $clean;
            $this->dispatch('simple-editor-load', target: 'paragraph', html: $clean);
        }

        $data = $this->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('event_types', 'name')->ignore($this->editing_id),
            ],
            'full_name' => ['nullable', 'string', 'max:160'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'include_on_bulletin' => ['boolean'],
            'whatsapp_enabled' => ['boolean'],
            'scopes' => ['array'],
            'scopes.*' => [Rule::in(EventTypeCatalogService::SCOPES)],
            'paragraph' => ['nullable', 'string', 'max:20000'],
            'report_layout' => ['required', 'in:list_only,narrative,intro_list'],
        ], [
            'name.required' => 'Informe a sigla ou o nome do tipo.',
            'name.unique' => 'Já existe um tipo com esta sigla ou nome.',
        ]);

        if (! EventTypeCatalogService::canEditScopes($user)) {
            unset($data['scopes']);
        }

        $type = $this->editing_id ? EventType::query()->findOrFail($this->editing_id) : null;
        $type = $catalog->save($type, $data, $user);

        $this->creating = false;
        $this->editing_id = $type->id;
        $this->sort_order = (int) $type->sort_order;

        $presets->saveParagraph($type->id, (string) $data['paragraph'], $data['report_layout']);
        session()->flash('status', 'Tipo guardado. A lista de batismos usa este texto na próxima geração.');
    }

    public function delete(EventTypeCatalogService $catalog): void
    {
        $user = auth()->user();
        abort_unless(EventTypeCatalogService::canManage($user), 403);

        $type = EventType::query()->findOrFail((int) $this->editing_id);
        $catalog->delete($type, $user);

        $this->editing_id = null;
        $this->creating = false;
        $this->confirmingDelete = false;
        session()->flash('status', 'Tipo excluído.');
    }

    public function render(EventTypeAudiencePresetService $presets, EventTypeCatalogService $catalog)
    {
        $types = EventType::query()
            ->with('audiencePreset')
            ->when(! $this->showInactive, fn ($q) => $q->where('is_active', true))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('full_name', 'like', $term)
                        ->orWhere('slug', 'like', $term);
                });
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $preview = '';
        if ($this->editing_id && trim($this->paragraph) !== '') {
            $preset = new EventTypeAudiencePreset(['invitation_paragraph' => $this->paragraph]);
            $draft = new Event([
                'title' => 'Reunião de exemplo',
                'starts_at' => now()->locale('pt_BR')->setTime(19, 30),
                'ends_at' => now()->locale('pt_BR')->setTime(21, 0),
            ]);
            $draft->setRelation('regional', new Regional(['name' => 'Regional Embu das Artes']));
            $draft->setRelation('location', new Location(['name' => 'Embu das Artes - Central']));
            $preview = $presets->renderParagraph($preset, $draft);
        }

        $editingType = $this->editing_id ? $types->firstWhere('id', $this->editing_id) ?? EventType::query()->find($this->editing_id) : null;

        return view('livewire.agenda.event-type-template-manager', [
            'types' => $types,
            'preview' => $preview,
            'fields' => $presets->placeholderCatalog(),
            'usage' => $editingType ? $catalog->usage($editingType) : null,
            'canEditScopes' => EventTypeCatalogService::canEditScopes(auth()->user()),
            'layouts' => [
                'list_only' => 'Tabela (batismo, santa ceia, mocidade, ensaio)',
                'narrative' => 'Parágrafo (reuniões regionais)',
                'intro_list' => 'Introdução e lista (RCO, RMA)',
            ],
        ]);
    }
}
