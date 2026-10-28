<?php

namespace App\Services;

use App\Models\Administration;
use App\Models\Event;
use App\Models\EventType;
use App\Models\ScopedRoleAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

class ScopedAccessService
{
    /**
     * Capability no âmbito (regional + administração opcional + tipo opcional).
     */
    public function canInScope(
        User $user,
        string $permission,
        ?int $regionalId,
        ?int $administrationId = null,
        ?int $eventTypeId = null,
    ): bool {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($regionalId === null) {
            return false;
        }

        $assignments = $this->assignmentsFor($user);
        if ($assignments->isEmpty()) {
            return $this->legacyCan($user, $permission, $regionalId, $administrationId);
        }

        foreach ($assignments as $assignment) {
            if ((int) $assignment->regional_id !== (int) $regionalId) {
                continue;
            }
            if (! $this->assignmentMatchesPlace($assignment, $administrationId)) {
                continue;
            }
            if (! $this->assignmentHasPermission($assignment, $user, $permission)) {
                continue;
            }
            if (! $this->assignmentAllowsEventType($assignment, $eventTypeId)) {
                continue;
            }

            return true;
        }

        return false;
    }

    public function canOnEvent(User $user, string $permission, Event $event): bool
    {
        return $this->canInScope(
            $user,
            $permission,
            $event->regional_id ? (int) $event->regional_id : null,
            $event->administration_id ? (int) $event->administration_id : null,
            $event->event_type_id ? (int) $event->event_type_id : null,
        );
    }

    /**
     * IDs de tipos permitidos no âmbito; null = todos.
     *
     * @return list<int>|null
     */
    public function allowedEventTypeIds(User $user, int $regionalId, ?int $administrationId = null): ?array
    {
        if ($user->isSuperAdmin()) {
            return null;
        }

        $assignments = $this->assignmentsFor($user)
            ->filter(fn (ScopedRoleAssignment $a) => (int) $a->regional_id === $regionalId
                && $this->assignmentMatchesPlace($a, $administrationId));

        if ($assignments->isEmpty()) {
            return $this->assignmentsFor($user)->isEmpty() ? null : [];
        }

        $ids = [];
        $unrestricted = false;
        foreach ($assignments as $assignment) {
            $assignment->loadMissing('eventTypes');
            if ($assignment->eventTypes->isEmpty()) {
                $unrestricted = true;
                break;
            }
            foreach ($assignment->eventTypes as $type) {
                $ids[] = (int) $type->id;
            }
        }

        if ($unrestricted) {
            return null;
        }

        return array_values(array_unique($ids));
    }

    /**
     * Administrações que o user pode gerir (não só “ver no chrome regional”).
     *
     * @return list<int>
     */
    public function manageableAdministrationIds(User $user, ?int $regionalId = null): array
    {
        if ($user->isSuperAdmin()) {
            $q = Administration::query()->where('is_active', true);
            if ($regionalId) {
                $q->where('regional_id', $regionalId);
            }

            return $q->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $assignments = $this->assignmentsFor($user);
        if ($assignments->isEmpty()) {
            // Legacy: home administration only (não todas da regional).
            if ($user->administration_id) {
                $admin = $user->administration;
                if ($admin && (! $regionalId || (int) $admin->regional_id === (int) $regionalId)) {
                    return [(int) $user->administration_id];
                }
            }

            return [];
        }

        return $assignments
            ->filter(function (ScopedRoleAssignment $a) use ($regionalId) {
                if ($a->administration_id === null) {
                    return false;
                }
                if ($regionalId && (int) $a->regional_id !== (int) $regionalId) {
                    return false;
                }

                return true;
            })
            ->pluck('administration_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function canManageAdministration(User $user, Administration $administration): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return in_array((int) $administration->id, $this->manageableAdministrationIds($user, (int) $administration->regional_id), true);
    }

    /**
     * Restringe query de eventos ao escopo das atribuições.
     */
    public function constrainEventsQuery(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        $assignments = $this->assignmentsFor($user);
        if ($assignments->isEmpty()) {
            $ids = $user->accessibleRegionalIds();

            return $query->whereIn('events.regional_id', $ids === [] ? [-1] : $ids);
        }

        return $query->where(function (Builder $outer) use ($assignments) {
            foreach ($assignments as $assignment) {
                $outer->orWhere(function (Builder $q) use ($assignment) {
                    $q->where('events.regional_id', $assignment->regional_id);
                    if ($assignment->administration_id) {
                        $q->where('events.administration_id', $assignment->administration_id);
                    } else {
                        $q->whereNull('events.administration_id');
                    }
                    $assignment->loadMissing('eventTypes');
                    if ($assignment->eventTypes->isNotEmpty()) {
                        $q->whereIn('events.event_type_id', $assignment->eventTypes->pluck('id')->all());
                    }
                });
            }
        });
    }

    /**
     * Backfill: uma atribuição a partir da home do user + primeiro role Spatie.
     */
    public function backfillFromUserHome(User $user): ?ScopedRoleAssignment
    {
        if ($user->isSuperAdmin()) {
            return null;
        }

        $regionalId = $user->organizationalRegionalId();
        if (! $regionalId) {
            return null;
        }

        $existing = ScopedRoleAssignment::query()->where('user_id', $user->id)->exists();
        if ($existing) {
            return null;
        }

        $role = $user->roles()->first();

        return ScopedRoleAssignment::query()->create([
            'user_id' => $user->id,
            'role_id' => $role?->id,
            'regional_id' => $regionalId,
            'administration_id' => $user->administration_id,
        ]);
    }

    /**
     * @return Collection<int, ScopedRoleAssignment>
     */
    protected function assignmentsFor(User $user): Collection
    {
        if (! $user->relationLoaded('scopedRoleAssignments')) {
            $user->load(['scopedRoleAssignments.eventTypes', 'scopedRoleAssignments.role']);
        }

        return $user->scopedRoleAssignments;
    }

    protected function assignmentMatchesPlace(ScopedRoleAssignment $assignment, ?int $administrationId): bool
    {
        // Assignment regional (adm null): só recursos regionais (adm null).
        if ($assignment->administration_id === null) {
            return $administrationId === null;
        }

        // Assignment de adm: só essa adm.
        return $administrationId !== null && (int) $assignment->administration_id === (int) $administrationId;
    }

    protected function assignmentHasPermission(ScopedRoleAssignment $assignment, User $user, string $permission): bool
    {
        if ($assignment->role_id) {
            $assignment->loadMissing('role.permissions');
            $role = $assignment->role;
            if ($role instanceof Role && $role->hasPermissionTo($permission)) {
                return true;
            }
        }

        // Fallback: capability Spatie global do user (compat).
        return $user->can($permission);
    }

    protected function assignmentAllowsEventType(ScopedRoleAssignment $assignment, ?int $eventTypeId): bool
    {
        if ($eventTypeId === null) {
            return true;
        }
        $assignment->loadMissing('eventTypes');
        if ($assignment->eventTypes->isEmpty()) {
            return true;
        }

        return $assignment->eventTypes->contains('id', $eventTypeId);
    }

    protected function legacyCan(User $user, string $permission, int $regionalId, ?int $administrationId): bool
    {
        if (! $user->can($permission)) {
            return false;
        }

        $regional = \App\Models\Regional::query()->find($regionalId);
        if (! $regional || ! $user->canAccessRegional($regional)) {
            return false;
        }

        if ($administrationId) {
            $admin = Administration::query()->find($administrationId);
            if (! $admin) {
                return false;
            }
            // Legacy estreito: só home adm, não todas da regional.
            if ($user->administration_id) {
                return (int) $user->administration_id === (int) $administrationId;
            }
            // User só regional sem assignments: recursos regionais; adm events negados no legacy novo.
            return false;
        }

        return true;
    }
}
