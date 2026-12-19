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

        $summary = implode("\n", [
            ($names->count() > 1 ? 'Papéis ' : 'Papel ').$names->implode(', ').' atribuído a '.$event->model->name,
            'Usuário que recebeu: '.$this->describe($event->model),
            'Papel atribuído: '.$names->implode(', '),
            'Concedido por: '.$this->describe(auth()->user()),
        ]);

        $this->alerts->notify('high_role_granted', $summary, [
            'user_id' => $event->model->getKey(),
            'user_name' => $event->model->name,
            'user_email' => $event->model->email,
            'roles' => $names->implode(', '),
            'by_user_id' => auth()->id(),
            'by_user_email' => auth()->user()?->email,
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

        $summary = implode("\n", [
            'Super-administrador concedido a '.$user->name,
            'Usuário que recebeu: '.$this->describe($user),
            'Concedido por: '.$this->describe(auth()->user()),
        ]);

        $this->alerts->notify('super_admin_granted', $summary, [
            'user_id' => $user->getKey(),
            'user_name' => $user->name,
            'user_email' => $user->email,
            'by_user_id' => auth()->id(),
            'by_user_email' => auth()->user()?->email,
        ], dedupKey: (string) $user->getKey());
    }

    private function describe(mixed $user): string
    {
        if (! $user instanceof User) {
            return 'sistema (sem utilizador com sessão, ex.: comando ou seed)';
        }

        $regional = $user->regional_id ? $user->regional?->name : null;

        return trim($user->name.' <'.$user->email.'>'.($regional ? ' · '.$regional : '').' · #'.$user->getKey());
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
