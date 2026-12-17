<?php

namespace App\Services\Agenda;

use App\Models\Event;
use App\Models\User;
use App\Services\OrganizationalLocationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Altera uma única data de uma série recorrente (remarcar, cancelar, voltar à regra)
 * sem mexer nas restantes. A data passa a ser exceção e a série não a recria nem a move.
 */
class EventOccurrenceService
{
    public const REASON_MIN = 5;

    public function __construct(
        protected OrganizationalLocationService $locations,
    ) {}

    /**
     * @param  array{starts_at?: mixed, ends_at?: mixed, location_id?: mixed, reason?: mixed}  $input
     */
    public function reschedule(Event $occurrence, User $user, array $input): Event
    {
        $this->assertOccurrence($occurrence);
        Gate::forUser($user)->authorize('update', $occurrence);
        $this->assertEditable($occurrence);

        $data = Validator::make($input, [
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'location_id' => ['nullable', 'integer'],
            'reason' => ['required', 'string', 'min:'.self::REASON_MIN, 'max:2000'],
        ], [
            'ends_at.after' => __('O fim tem de ser depois do início.'),
            'reason.required' => __('Informe o motivo da alteração desta data.'),
            'reason.min' => __('Descreva o motivo com pelo menos :min caracteres.'),
        ])->validate();

        $locationId = isset($data['location_id']) && (int) $data['location_id'] > 0 ? (int) $data['location_id'] : null;
        if ($locationId !== null && $occurrence->regional_id) {
            $allowed = $this->locations->mergeCurrentLocation(
                $this->locations->selectableIdsForRegional((int) $occurrence->regional_id),
                $occurrence->location_id
            );
            $this->locations->assertLocationAllowed($locationId, $allowed);
        }

        $before = [
            'starts_at' => $occurrence->starts_at?->toIso8601String(),
            'ends_at' => $occurrence->ends_at?->toIso8601String(),
            'location_id' => $occurrence->location_id,
        ];

        return DB::transaction(function () use ($occurrence, $user, $data, $locationId, $before) {
            $occurrence->forceFill([
                'recurrence_original_starts_at' => $occurrence->seriesSlotStartsAt(),
                'recurrence_exception_reason' => trim($data['reason']),
                'starts_at' => Carbon::parse($data['starts_at']),
                'ends_at' => Carbon::parse($data['ends_at']),
                'location_id' => $locationId,
            ])->save();

            $this->audit($occurrence, $user, 'occurrence_rescheduled', 'Data da série remarcada', [
                'reason' => trim($data['reason']),
                'before' => $before,
                'after' => [
                    'starts_at' => $occurrence->starts_at->toIso8601String(),
                    'ends_at' => $occurrence->ends_at->toIso8601String(),
                    'location_id' => $occurrence->location_id,
                ],
            ]);

            return $occurrence->fresh();
        });
    }

    public function cancel(Event $occurrence, User $user, string $reason): Event
    {
        $this->assertOccurrence($occurrence);
        Gate::forUser($user)->authorize('cancel', $occurrence);
        $this->assertEditable($occurrence);
        $reason = $this->validatedReason($reason, __('Informe o motivo do cancelamento desta data.'));

        return DB::transaction(function () use ($occurrence, $user, $reason) {
            $occurrence->forceFill([
                'recurrence_original_starts_at' => $occurrence->seriesSlotStartsAt(),
                'recurrence_exception_reason' => $reason,
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
            ])->save();

            $this->audit($occurrence, $user, 'occurrence_cancelled', 'Data da série cancelada', [
                'reason' => $reason,
                'starts_at' => $occurrence->starts_at->toIso8601String(),
            ]);

            return $occurrence->fresh();
        });
    }

    /**
     * Desfaz a exceção: a data volta ao horário, local e situação da série.
     */
    public function restore(Event $occurrence, User $user, string $reason): Event
    {
        $this->assertOccurrence($occurrence);
        Gate::forUser($user)->authorize('update', $occurrence);
        if (! $occurrence->isRecurrenceException()) {
            throw ValidationException::withMessages([
                'reason' => [__('Esta data já segue a série.')],
            ]);
        }
        $parent = $this->parentOrFail($occurrence);
        if (in_array($parent->status, ['cancelled', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'reason' => [__('A série está cancelada; não é possível restaurar esta data.')],
            ]);
        }
        $reason = $this->validatedReason($reason, __('Informe o motivo para voltar à data da série.'));

        $start = Carbon::parse($occurrence->recurrence_original_starts_at);
        $duration = Carbon::parse($parent->starts_at)->diffInSeconds(Carbon::parse($parent->ends_at));

        return DB::transaction(function () use ($occurrence, $user, $reason, $parent, $start, $duration) {
            $previous = [
                'starts_at' => $occurrence->starts_at?->toIso8601String(),
                'status' => $occurrence->status,
            ];

            $occurrence->forceFill([
                'starts_at' => $start,
                'ends_at' => $start->copy()->addSeconds($duration),
                'location_id' => $parent->location_id,
                'meeting_room_id' => $parent->meeting_room_id,
                'status' => $parent->status,
                'cancellation_reason' => null,
                'cancelled_at' => null,
                'cancelled_by' => null,
                'recurrence_original_starts_at' => null,
                'recurrence_exception_reason' => null,
            ])->save();

            $this->audit($occurrence, $user, 'occurrence_restored', 'Data da série restaurada', [
                'reason' => $reason,
                'before' => $previous,
                'original_starts_at' => $start->toIso8601String(),
                'starts_at' => $occurrence->starts_at->toIso8601String(),
            ]);

            return $occurrence->fresh();
        });
    }

    protected function assertOccurrence(Event $occurrence): void
    {
        if (! $occurrence->isSeriesOccurrence()) {
            throw ValidationException::withMessages([
                'reason' => [__('Este evento não faz parte de uma série recorrente.')],
            ]);
        }
    }

    protected function assertEditable(Event $occurrence): void
    {
        $parent = $this->parentOrFail($occurrence);

        if (in_array($parent->status, ['cancelled', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'reason' => [__('A série está cancelada; não é possível alterar esta data.')],
            ]);
        }

        if ($occurrence->status === 'cancelled') {
            throw ValidationException::withMessages([
                'reason' => [__('Esta data já foi cancelada. Volte à data da série antes de remarcar.')],
            ]);
        }

        if ($occurrence->ends_at && $occurrence->ends_at->isPast()) {
            throw ValidationException::withMessages([
                'reason' => [__('Esta data já aconteceu e não pode ser alterada.')],
            ]);
        }
    }

    protected function parentOrFail(Event $occurrence): Event
    {
        $parent = $occurrence->parent;
        if (! $parent) {
            throw ValidationException::withMessages([
                'reason' => [__('A série desta data não foi encontrada.')],
            ]);
        }

        return $parent;
    }

    protected function validatedReason(string $reason, string $requiredMessage): string
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => [$requiredMessage]]);
        }
        if (mb_strlen($reason) < self::REASON_MIN) {
            throw ValidationException::withMessages([
                'reason' => [__('Descreva o motivo com pelo menos :min caracteres.', ['min' => self::REASON_MIN])],
            ]);
        }

        return mb_substr($reason, 0, 2000);
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    protected function audit(Event $occurrence, User $user, string $event, string $description, array $properties): void
    {
        activity()
            ->causedBy($user)
            ->performedOn($occurrence)
            ->event($event)
            ->withProperties(array_merge([
                'series_id' => $occurrence->parent_event_id,
                'regional_id' => $occurrence->regional_id,
                'original_starts_at' => $occurrence->recurrence_original_starts_at?->toIso8601String(),
            ], $properties))
            ->log($description);
    }
}
