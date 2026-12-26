<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Cadastro dos tipos de evento (sigla, nome por extenso, ativo, ordem e padrões do evento novo).
 * Onde o tipo pode ser usado (regional / administração) muda quem cria eventos dele, por isso só
 * o super-admin altera.
 */
class EventTypeCatalogService
{
    public const SCOPES = ['regional', 'administration'];

    public static function canManage(?User $user): bool
    {
        return $user !== null && ($user->isSuperAdmin() || $user->can('gerenciar_avisos'));
    }

    public static function canEditScopes(?User $user): bool
    {
        return $user !== null && $user->isSuperAdmin();
    }

    /**
     * @param  array{name: string, full_name?: ?string, is_active?: bool, sort_order?: ?int, include_on_bulletin?: bool, whatsapp_enabled?: bool, scopes?: list<string>}  $data
     */
    public function save(?EventType $type, array $data, User $user): EventType
    {
        if (! self::canManage($user)) {
            throw ValidationException::withMessages(['name' => 'Sem permissão para gerenciar tipos de evento.']);
        }

        $name = trim(preg_replace('/\s+/u', ' ', $data['name']) ?? '');
        $fullName = trim(preg_replace('/\s+/u', ' ', (string) ($data['full_name'] ?? '')) ?? '');

        $meta = $type?->meta ?? ['report_section' => null];
        $meta['default_include_on_baptism_list'] = (bool) ($data['include_on_bulletin'] ?? ($meta['default_include_on_baptism_list'] ?? false));
        $meta['default_whatsapp_enabled'] = (bool) ($data['whatsapp_enabled'] ?? ($meta['default_whatsapp_enabled'] ?? true));

        if (self::canEditScopes($user) && array_key_exists('scopes', $data)) {
            $scopes = array_values(array_intersect(self::SCOPES, (array) $data['scopes']));
            if ($scopes === []) {
                throw ValidationException::withMessages(['scopes' => 'Marque pelo menos onde o tipo pode ser usado.']);
            }
            $meta['allowed_scopes'] = $scopes;
        } elseif (! $type) {
            $meta['allowed_scopes'] = ['regional'];
        }

        $attributes = [
            'name' => $name,
            'full_name' => $fullName === '' ? null : $fullName,
            'is_active' => (bool) ($data['is_active'] ?? $type?->is_active ?? true),
            'meta' => $meta,
        ];

        return DB::transaction(function () use ($type, $attributes, $data, $name) {
            if ($type) {
                $attributes['sort_order'] = (int) ($data['sort_order'] ?? $type->sort_order);
                $type->update($attributes);

                return $type;
            }

            return EventType::query()->create($attributes + [
                'slug' => $this->uniqueSlug($name),
                'sort_order' => isset($data['sort_order'])
                    ? (int) $data['sort_order']
                    : ((int) EventType::query()->max('sort_order')) + 10,
            ]);
        });
    }

    /**
     * @return array{events: int, assignments: int}
     */
    public function usage(EventType $type): array
    {
        return [
            'events' => Event::query()->where('event_type_id', $type->id)->count(),
            'assignments' => DB::table('scoped_role_assignment_event_type')->where('event_type_id', $type->id)->count(),
        ];
    }

    public function delete(EventType $type, User $user): void
    {
        if (! self::canManage($user)) {
            throw ValidationException::withMessages(['delete' => 'Sem permissão para gerenciar tipos de evento.']);
        }

        $usage = $this->usage($type);
        if ($usage['events'] > 0 || $usage['assignments'] > 0) {
            throw ValidationException::withMessages([
                'delete' => 'Este tipo está em uso ('.$usage['events'].' evento(s), '.$usage['assignments'].' acesso(s) de usuário). Desative-o em vez de excluir.',
            ]);
        }

        DB::transaction(function () use ($type, $user) {
            activity()
                ->performedOn($type)
                ->causedBy($user)
                ->withProperties(['name' => $type->name, 'slug' => $type->slug])
                ->log('event_type_deleted');
            $type->delete();
        });
    }

    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'tipo';
        }

        $slug = $base;
        $suffix = 2;
        while (EventType::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
