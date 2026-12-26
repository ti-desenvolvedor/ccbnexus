<?php

namespace App\Services\Agenda;

use App\Models\Event;
use App\Models\EventRoleTemplate;
use App\Models\MinistryServant;
use App\Models\User;
use App\Services\BaptismListAutoSync;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * Quem atende numa data só (por exemplo, cada data de uma série). A pessoa vem do cadastro
 * de servos da mesma regional do evento; vazio tira a marcação.
 */
class EventAttendantService
{
    /** @return bool true quando a marcação mudou */
    public function assign(Event $event, ?int $servantId, User $user): bool
    {
        if (! Gate::forUser($user)->allows('update', $event) || $event->status === 'cancelled') {
            throw new AuthorizationException;
        }

        $templateId = EventRoleTemplate::query()->where('slug', 'atende')->value('id');
        $existing = $templateId
            ? $event->roleAssignments()->where('event_role_template_id', $templateId)->first()
            : null;
        $before = $existing?->assignee_label;
        $beforeId = (int) data_get($existing?->meta, 'ministry_servant_id') ?: null;

        if ($servantId) {
            $servant = MinistryServant::query()->findOrFail($servantId);
            if ((int) $servant->regional_id !== (int) $event->regional_id) {
                throw new AuthorizationException;
            }
            if ($beforeId === (int) $servant->id && $before === $servant->full_name) {
                return false;
            }
            $servant->assignTo($event);
            $after = $servant->full_name;
        } else {
            if (! $existing) {
                return false;
            }
            $existing->delete();
            $after = null;
        }

        activity()
            ->performedOn($event)
            ->causedBy($user)
            ->event('event_attendant_changed')
            ->withProperties([
                'starts_at' => $event->starts_at?->toIso8601String(),
                'before' => $before,
                'after' => $after,
                'ministry_servant_id' => $servantId,
            ])
            ->log('Quem atende alterado nesta data');

        app(BaptismListAutoSync::class)->eventChanged($event);

        return true;
    }
}
