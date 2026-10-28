<?php

namespace App\Livewire\Agenda;

use App\Models\Event;
use App\Models\EventType;
use App\Models\Location;
use App\Services\Agenda\EventQuickEditor;
use App\Services\OrganizationalContextService;
use App\Services\OrganizationalLocationService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

class EventQuickDrawer extends Component
{
    use AuthorizesRequests;

    public bool $open = false;

    public string $mode = 'create';

    public ?int $eventId = null;

    public string $title = '';

    public string $starts_at = '';

    public string $ends_at = '';

    public ?int $event_type_id = null;

    public ?int $location_id = null;

    public string $status = 'draft';

    public ?int $regional_id = null;

    #[On('agenda-quick-create')]
    public function openCreate(string $day, EventQuickEditor $editor): void
    {
        $this->authorize('create', Event::class);
        $user = auth()->user();
        $defaults = $editor->defaultsForDay($user, $day);

        $this->mode = 'create';
        $this->eventId = null;
        $this->fill($defaults);
        $this->resetErrorBag();
        $this->open = true;
    }

    #[On('agenda-quick-edit')]
    public function openEdit(int $eventId, EventQuickEditor $editor): void
    {
        $event = Event::query()->findOrFail($eventId);
        $this->authorize('update', $event);

        if ($event->is_occurrence && $event->parent_event_id) {
            $this->redirect(route('agenda.events.edit', $event->parent_event_id), navigate: true);

            return;
        }

        $this->mode = 'edit';
        $this->eventId = $event->id;
        $this->fill($editor->defaultsFromEvent($event));
        $this->resetErrorBag();
        $this->open = true;
    }

    public function close(): void
    {
        $this->open = false;
        $this->resetErrorBag();
    }

    public function save(EventQuickEditor $editor): void
    {
        $user = auth()->user();
        $payload = [
            'title' => $this->title,
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
            'event_type_id' => $this->event_type_id ? (int) $this->event_type_id : null,
            'location_id' => $this->location_id ? (int) $this->location_id : null,
            'status' => $this->status,
            'regional_id' => $this->regional_id ? (int) $this->regional_id : null,
        ];

        try {
            if ($this->mode === 'edit' && $this->eventId) {
                $event = Event::query()->findOrFail($this->eventId);
                $this->authorize('update', $event);
                $editor->update($event, $user, $payload);
                session()->flash('status', __('Evento atualizado.'));
            } else {
                $this->authorize('create', Event::class);
                $editor->create($user, $payload);
                session()->flash('status', __('Evento criado.'));
            }
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        $this->open = false;
        $this->dispatch('agenda-events-changed');
    }

    public function fullEditorUrl(): string
    {
        if ($this->mode === 'edit' && $this->eventId) {
            return route('agenda.events.edit', $this->eventId);
        }

        return route('agenda.events.create', array_filter([
            'starts_at' => $this->starts_at ?: null,
            'ends_at' => $this->ends_at ?: null,
        ]));
    }

    public function render(OrganizationalContextService $context, OrganizationalLocationService $locations)
    {
        $user = auth()->user();
        $regionalId = $this->regional_id ?? $context->activeRegionalId() ?? $user?->organizationalRegionalId();

        $types = EventType::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $ids = $regionalId ? $locations->selectableIdsForRegional((int) $regionalId) : [];
        $locationOptions = $ids === []
            ? collect()
            : $locations->orderedLocationsQuery($ids)->limit(200)->get();

        return view('livewire.agenda.event-quick-drawer', [
            'types' => $types,
            'locations' => $locationOptions,
        ]);
    }
}
