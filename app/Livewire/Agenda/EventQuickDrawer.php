<?php

namespace App\Livewire\Agenda;

use App\Models\Event;
use App\Models\EventType;
use App\Services\Agenda\EventOccurrenceService;
use App\Services\Agenda\EventQuickEditor;
use App\Services\Agenda\EventSchedulePeriod;
use App\Services\OrganizationalContextService;
use App\Services\OrganizationalLocationService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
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

    #[Locked]
    public string $schedule_starts_at = '';

    #[Locked]
    public string $schedule_ends_at = '';

    public ?int $event_type_id = null;

    public ?int $location_id = null;

    public string $status = 'draft';

    public ?int $regional_id = null;

    public string $reason = '';

    public ?int $seriesId = null;

    public string $seriesSlotLabel = '';

    public bool $occurrenceCancelled = false;

    public bool $occurrenceIsException = false;

    public string $exceptionReason = '';

    #[On('agenda-quick-create')]
    public function openCreate(string $day, EventQuickEditor $editor): void
    {
        $this->authorize('create', Event::class);
        $user = auth()->user();
        $defaults = $editor->defaultsForDay($user, $day);

        $this->mode = 'create';
        $this->eventId = null;
        $this->fill($defaults);
        $this->rememberSchedulePeriod();
        $this->resetErrorBag();
        $this->open = true;
    }

    #[On('agenda-quick-edit')]
    public function openEdit(int $eventId, EventQuickEditor $editor): void
    {
        $event = Event::query()->findOrFail($eventId);
        $this->authorize('update', $event);

        $this->eventId = $event->id;
        $this->fill($editor->defaultsFromEvent($event));
        $this->rememberSchedulePeriod();
        $this->reason = '';
        $this->resetErrorBag();

        if ($event->isSeriesOccurrence()) {
            $this->loadOccurrenceState($event);
        } else {
            $this->mode = 'edit';
            $this->seriesId = null;
        }

        $this->open = true;
    }

    public function close(): void
    {
        $this->open = false;
        $this->resetErrorBag();
    }

    public function cancelOccurrence(EventOccurrenceService $occurrences): void
    {
        $event = $this->occurrenceOrFail();
        $this->runOccurrenceAction(fn () => $occurrences->cancel($event, auth()->user(), $this->reason), __('Data cancelada. As outras datas da série não mudaram.'));
    }

    public function restoreOccurrence(EventOccurrenceService $occurrences): void
    {
        $event = $this->occurrenceOrFail();
        $this->runOccurrenceAction(fn () => $occurrences->restore($event, auth()->user(), $this->reason), __('Data voltou a seguir a série.'));
    }

    public function updatedStartsAt(): void
    {
        $this->syncEndWithStartPeriod(commit: false);
    }

    public function save(EventQuickEditor $editor, EventOccurrenceService $occurrences): void
    {
        $this->syncEndWithStartPeriod();

        if ($this->mode === 'occurrence') {
            $event = $this->occurrenceOrFail();
            $this->runOccurrenceAction(fn () => $occurrences->reschedule($event, auth()->user(), [
                'starts_at' => $this->starts_at,
                'ends_at' => $this->ends_at,
                'location_id' => $this->location_id ? (int) $this->location_id : null,
                'reason' => $this->reason,
            ]), __('Data alterada. As outras datas da série não mudaram.'));

            return;
        }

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

    protected function loadOccurrenceState(Event $event): void
    {
        $tz = config('app.timezone');
        $this->mode = 'occurrence';
        $this->seriesId = (int) $event->parent_event_id;
        $this->occurrenceCancelled = $event->status === 'cancelled';
        $this->occurrenceIsException = $event->isRecurrenceException();
        $this->exceptionReason = (string) ($event->recurrence_exception_reason ?? '');
        $slot = $event->seriesSlotStartsAt()->copy()->timezone($tz)->locale(app()->getLocale());
        $this->seriesSlotLabel = $slot->translatedFormat('l, d/m/Y').' às '.$slot->format('H:i');
    }

    protected function occurrenceOrFail(): Event
    {
        $event = Event::query()->findOrFail((int) $this->eventId);
        abort_unless($event->isSeriesOccurrence(), 404);

        return $event;
    }

    protected function runOccurrenceAction(callable $action, string $message): void
    {
        $this->resetErrorBag();

        try {
            $action();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        session()->flash('status', $message);
        $this->open = false;
        $this->reason = '';
        $this->dispatch('agenda-events-changed');
    }

    protected function syncEndWithStartPeriod(bool $commit = true): void
    {
        $synced = app(EventSchedulePeriod::class)->reconcile(
            $this->schedule_starts_at,
            $this->schedule_ends_at,
            $this->starts_at,
            $this->ends_at,
        );

        $this->starts_at = $synced['starts_at'];
        $this->ends_at = $synced['ends_at'];

        if ($commit) {
            $this->rememberSchedulePeriod();
        }
    }

    protected function rememberSchedulePeriod(): void
    {
        $this->schedule_starts_at = $this->starts_at;
        $this->schedule_ends_at = $this->ends_at;
    }

    public function fullEditorUrl(): string
    {
        if ($this->mode === 'occurrence' && $this->seriesId) {
            return route('agenda.events.edit', $this->seriesId);
        }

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
        $this->syncEndWithStartPeriod();
        $regionalId = $this->regional_id ?? $context->activeRegionalId() ?? $user?->organizationalRegionalId();

        $types = EventType::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $ids = $regionalId
            ? $locations->mergeCurrentLocation($locations->selectableIdsForRegional((int) $regionalId), $this->location_id)
            : [];
        $locationOptions = $ids === []
            ? collect()
            : $locations->orderedLocationsQuery($ids)->limit(200)->get();

        return view('livewire.agenda.event-quick-drawer', [
            'types' => $types,
            'locations' => $locationOptions,
        ]);
    }
}
