<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Security\SecurityAlertService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Events\RoleAttached;
use Spatie\Permission\Models\Role;

class SecurityAlertSubscriber
{
    public function __construct(private SecurityAlertService $alerts)
    {
    }

    public function handleLockout(Lockout $event): void
    {
        $this->alerts->notify(
            'login_lockout',
            'Login bloqueado após tentativas falhadas',
            ['ip' => $event->request->ip()],
            dedupKey: (string) $event->request->ip(),
        );
    }

    public function handleRoleAttached(RoleAttached $event): void
    {
        if (! $event->model instanceof User) {
            return;
        }

        $high = (array) config('nexus.security.alerts.high_roles', []);
        $names = $this->roleNames($event->rolesOrIds)->intersect($high);
        if ($names->isEmpty()) {
            return;
        }

        $this->alerts->notify('high_role_granted', 'Papel alto atribuído: '.$names->implode(', '), [
            'user_id' => $event->model->getKey(),
            'user_email' => $event->model->email,
            'by_user_id' => auth()->id(),
        ]);
    }

    public function handleActivityCreated(Activity $activity): void
    {
        $events = (array) config('nexus.security.alerts.activity_events', []);
        if (! array_key_exists((string) $activity->event, $events)) {
            return;
        }

        $this->alerts->notify((string) $activity->event, (string) $events[$activity->event], [
            'subject' => $activity->subject_type ? class_basename($activity->subject_type).'#'.$activity->subject_id : null,
            'causer_id' => $activity->causer_id,
            'justification' => $activity->properties['justification'] ?? null,
        ]);
    }

    public function handleUserSaved(User $user): void
    {
        if (! $user->is_super_admin || ! ($user->wasRecentlyCreated || $user->wasChanged('is_super_admin'))) {
            return;
        }

        $this->alerts->notify('super_admin_granted', 'Super-administrador concedido', [
            'user_id' => $user->getKey(),
            'user_email' => $user->email,
            'by_user_id' => auth()->id(),
        ], dedupKey: (string) $user->getKey());
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(Lockout::class, [self::class, 'handleLockout']);
        $events->listen(RoleAttached::class, [self::class, 'handleRoleAttached']);
        $events->listen('eloquent.created: '.Activity::class, [self::class, 'handleActivityCreated']);
        $events->listen('eloquent.saved: '.User::class, [self::class, 'handleUserSaved']);
    }

    /**
     * @return Collection<int, string>
     */
    private function roleNames(mixed $rolesOrIds): Collection
    {
        return collect(is_iterable($rolesOrIds) ? $rolesOrIds : [$rolesOrIds])
            ->map(function ($role) {
                if ($role instanceof Role) {
                    return $role->name;
                }

                return Role::query()->find($role)?->name;
            })
            ->filter()
            ->values();
    }
}
