<?php

namespace App\Services\Agenda;

use App\Models\Event;
use App\Models\EventType;
use App\Models\User;
use App\Services\EventService;
use App\Services\OrganizationalContextService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EventQuickEditor
{
    public function __construct(
        protected EventService $events,
        protected OrganizationalContextService $context,
    ) {}

    /**
     * Defaults for opening the create drawer on a calendar day (local date Y-m-d).
     *
     * @return array{title: string, starts_at: string, ends_at: string, event_type_id: ?int, location_id: ?int, status: string, regional_id: ?int}
     */
    public function defaultsForDay(User $user, string $day): array
    {
        $date = Carbon::parse($day)->startOfDay();
        $starts = $date->copy()->setTime(9, 0);
        $ends = $date->copy()->setTime(11, 0);

        return [
            'title' => '',
            'starts_at' => $starts->format('Y-m-d\TH:i'),
            'ends_at' => $ends->format('Y-m-d\TH:i'),
            'event_type_id' => EventType::query()->where('is_active', true)->orderBy('sort_order')->value('id'),
            'location_id' => null,
            'status' => 'draft',
            'regional_id' => $this->context->activeRegionalId() ?? $user->organizationalRegionalId(),
        ];
    }

    /**
     * @return array{title: string, starts_at: string, ends_at: string, event_type_id: ?int, location_id: ?int, status: string, regional_id: ?int}
     */
    public function defaultsFromEvent(Event $event): array
    {
        return [
            'title' => (string) $event->title,
            'starts_at' => $event->starts_at->format('Y-m-d\TH:i'),
            'ends_at' => $event->ends_at->format('Y-m-d\TH:i'),
            'event_type_id' => $event->event_type_id,
            'location_id' => $event->location_id,
            'status' => $event->status,
            'regional_id' => $event->regional_id,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function create(User $user, array $input): Event
    {
        $data = $this->validated($input, $user);

        return $this->events->store(array_merge($data, [
            'attendance_mode' => 'in_person',
            'whatsapp_enabled' => false,
            'is_occurrence' => false,
        ]), $user);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function update(Event $event, User $user, array $input): Event
    {
        if ($event->is_occurrence && $event->parent_event_id) {
            throw ValidationException::withMessages([
                'title' => [__('Edite a série pai no formulário completo.')],
            ]);
        }

        $data = $this->validated($input, $user, $event);

        return $this->events->update($event, $data, $user);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function validated(array $input, User $user, ?Event $existing = null): array
    {
        $regionalId = $input['regional_id'] ?? $this->context->activeRegionalId() ?? $user->organizationalRegionalId();

        $validator = Validator::make($input, [
            'title' => ['required', 'string', 'max:180'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'event_type_id' => ['required', 'integer', Rule::exists('event_types', 'id')],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
            'status' => ['required', Rule::in(['draft', 'pending_approval', 'published'])],
            'regional_id' => ['nullable', 'integer', Rule::exists('regionals', 'id')],
        ]);

        $data = $validator->validate();
        $data['regional_id'] = $data['regional_id'] ?? $regionalId;

        if (! $user->isSuperAdmin() && $data['regional_id']) {
            $allowed = $user->accessibleRegionalIds();
            if (! in_array((int) $data['regional_id'], $allowed, true)) {
                throw ValidationException::withMessages([
                    'regional_id' => [__('Regional fora do seu escopo.')],
                ]);
            }
        }

        if ($existing && ! $user->isSuperAdmin() && $existing->regional_id) {
            if (! in_array((int) $existing->regional_id, $user->accessibleRegionalIds(), true)) {
                throw ValidationException::withMessages([
                    'regional_id' => [__('Evento fora do seu escopo.')],
                ]);
            }
        }

        $data['starts_at'] = Carbon::parse($data['starts_at']);
        $data['ends_at'] = Carbon::parse($data['ends_at']);

        return $data;
    }
}
