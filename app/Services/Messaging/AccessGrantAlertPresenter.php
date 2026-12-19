<?php

namespace App\Services\Messaging;

use App\Models\SystemMessage;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Detalhe legível dos alertas de concessão de acesso (papel elevado / super-admin):
 * quem recebeu, qual papel e quem concedeu. Funciona também com alertas antigos,
 * cujo texto não trazia o usuário mas cujo meta.context guardava os IDs.
 */
class AccessGrantAlertPresenter
{
    public const TYPES = ['high_role_granted', 'super_admin_granted'];

    /**
     * @param  iterable<SystemMessage>  $messages
     * @return array<int, array{title:string, target:string, targetId:?int, canOpen:bool, role:?string, grantedBy:string}>
     */
    public function present(iterable $messages, ?User $viewer = null): array
    {
        $grants = collect($messages)
            ->filter(fn (SystemMessage $message) => $message->kind === SystemMessage::KIND_ALERT
                && in_array($message->meta['type'] ?? null, self::TYPES, true));

        if ($grants->isEmpty()) {
            return [];
        }

        $users = $this->users($grants);
        $views = [];
        foreach ($grants as $message) {
            $context = (array) ($message->meta['context'] ?? []);
            $target = $this->label($users->get((int) ($context['user_id'] ?? 0)), $context['user_name'] ?? null, $context['user_email'] ?? null, $context['user_id'] ?? null);
            $grantedBy = isset($context['by_user_id']) || isset($context['by_user_email'])
                ? $this->label($users->get((int) ($context['by_user_id'] ?? 0)), null, $context['by_user_email'] ?? null, $context['by_user_id'] ?? null)
                : 'Sistema (comando ou seed, sem sessão)';
            $role = $message->meta['type'] === 'high_role_granted' ? $this->role($message, $context) : null;
            $targetUser = $users->get((int) ($context['user_id'] ?? 0));
            $shortName = $targetUser?->name ?? ($context['user_name'] ?? $context['user_email'] ?? 'usuário');

            $views[$message->id] = [
                'title' => $role !== null
                    ? 'Papel '.$role.' atribuído a '.$shortName
                    : 'Super-administrador concedido a '.$shortName,
                'target' => $target,
                'targetId' => $targetUser?->id,
                'canOpen' => $targetUser !== null && $viewer?->can('update', $targetUser) === true,
                'role' => $role ?? 'Super-administrador (acesso total)',
                'grantedBy' => $grantedBy,
            ];
        }

        return $views;
    }

    /**
     * @param  Collection<int, SystemMessage>  $grants
     * @return Collection<int, User>
     */
    protected function users(Collection $grants): Collection
    {
        $ids = $grants
            ->flatMap(fn (SystemMessage $message) => [
                $message->meta['context']['user_id'] ?? null,
                $message->meta['context']['by_user_id'] ?? null,
            ])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        return $ids->isEmpty()
            ? collect()
            : User::query()->with('regional:id,name')->whereIn('id', $ids)->get()->keyBy('id');
    }

    protected function label(?User $user, mixed $name, mixed $email, mixed $id): string
    {
        if ($user !== null) {
            return $user->name.' ('.$user->email.')'.($user->regional?->name ? ' · '.$user->regional->name : '');
        }

        $parts = array_filter([(string) $name, $email ? '('.$email.')' : null]);

        if ($parts !== []) {
            return implode(' ', $parts).($id ? ' · usuário removido' : '');
        }

        return $id ? 'Usuário #'.$id.' · removido' : 'Não registado neste alerta';
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function role(SystemMessage $message, array $context): string
    {
        if (! empty($context['roles'])) {
            return (string) $context['roles'];
        }

        if (preg_match('/Papel alto atribuído:\s*(.+)/u', (string) $message->body, $match)) {
            return trim($match[1]);
        }

        return 'elevado';
    }
}
