<?php

namespace App\Services\Agenda;

use App\Models\Event;
use App\Models\EventType;
use App\Models\User;
use App\Models\WhatsAppGroup;
use App\Models\WhatsAppNoticeTemplate;
use App\Services\BaptismListReportBuilder;
use App\Services\EventService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Edição em lote de eventos da regional ativa: público na lista de batismos, estrutura e avisos.
 * Só muda o que foi pedido; a série leva a mudança para todas as datas.
 */
class EventBulkEdit
{
    public const MODE_AUDIENCE = 'publico';

    public const MODE_STRUCTURE = 'estrutura';

    public const MODE_NOTICES = 'avisos';

    public const MODES = [self::MODE_AUDIENCE, self::MODE_STRUCTURE, self::MODE_NOTICES];

    public const MAX_RESULTS = 300;

    public const MAX_PER_BATCH = 200;

    /** @var array<string, string> */
    public const STRUCTURE_FLAGS = [
        'needs_sound_controller' => 'Controlador de som',
        'needs_av' => 'Audiovisual',
        'needs_parking' => 'Estacionamento',
        'needs_meals' => 'Refeições',
        'needs_nursing' => 'Enfermagem',
        'needs_valet' => 'Manobrista',
        'has_libras' => 'Intérprete de Libras',
        'needs_other_materials' => 'Outros materiais',
    ];

    /** @var array<string, string> */
    public const MEAL_FLAGS = [
        'meal_coffee' => 'Café',
        'meal_lunch' => 'Almoço',
        'meal_snack' => 'Lanche',
        'meal_dinner' => 'Jantar',
    ];

    /** @var array<string, string> */
    public const NOTICE_FLAGS = [
        'include_on_baptism_list' => 'Entra na lista de batismos',
        'whatsapp_enabled' => 'Envia aviso no WhatsApp',
    ];

    public function __construct(private EventService $events) {}

    /**
     * @return Collection<int, EventType>
     */
    public function eventTypes(string $mode): Collection
    {
        return EventType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (EventType $type) => $mode !== self::MODE_AUDIENCE || $this->usesAudience($type))
            ->values();
    }

    /**
     * @return Collection<int, Event>
     */
    public function search(User $user, int $regionalId, string $mode, string $term, ?int $eventTypeId, Carbon $from, Carbon $to): Collection
    {
        $typeIds = $this->eventTypes($mode)->pluck('id')->all();
        if ($eventTypeId !== null) {
            $typeIds = in_array($eventTypeId, $typeIds, true) ? [$eventTypeId] : [];
        }
        $term = trim($term);

        return Event::query()
            ->with(['eventType:id,name,slug,meta', 'location:id,name,city', 'whatsappNoticeTemplate:id,name'])
            ->withCount(['occurrences', 'whatsappGroups'])
            ->where('regional_id', $regionalId)
            ->where('is_occurrence', false)
            ->whereNull('parent_event_id')
            ->whereIn('event_type_id', $typeIds)
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->whereBetween('starts_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($term !== '', fn (Builder $q) => $q->where(function (Builder $match) use ($term) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                $match->where('title', 'like', $like)
                    ->orWhereHas('location', fn (Builder $location) => $location->where('name', 'like', $like));
            }))
            ->orderBy('starts_at')
            ->limit(self::MAX_RESULTS)
            ->get()
            ->filter(fn (Event $event) => Gate::forUser($user)->allows('update', $event))
            ->values();
    }

    /**
     * Modelos do WhatsApp que valem para a regional (globais ou dela).
     *
     * @return Collection<int, WhatsAppNoticeTemplate>
     */
    public function templates(int $regionalId): Collection
    {
        return WhatsAppNoticeTemplate::query()
            ->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('regional_id')->orWhere('regional_id', $regionalId))
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'name', 'regional_id']);
    }

    /**
     * @return Collection<int, WhatsAppGroup>
     */
    public function groups(int $regionalId): Collection
    {
        return WhatsAppGroup::query()
            ->where('regional_id', $regionalId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /** Texto padrão do tipo, mostrado quando o evento não tem texto próprio. */
    public function defaultText(?EventType $type): string
    {
        $section = BaptismListReportBuilder::sectionForType($type);

        return (string) ($type?->meta['report_audience_intro'] ?? BaptismListReportBuilder::DEFAULT_AUDIENCE_INTROS[$section] ?? '');
    }

    /**
     * Texto vazio volta cada evento ao texto padrão do tipo.
     *
     * @param  list<int>  $ids
     */
    public function applyAudience(User $user, int $regionalId, array $ids, string $text): int
    {
        $text = EventService::normalizeBulletinAudience($text);
        if (mb_strlen($text) > EventService::BULLETIN_AUDIENCE_MAX) {
            throw ValidationException::withMessages(['audienceText' => [__('O texto pode ter no máximo :max caracteres.', ['max' => EventService::BULLETIN_AUDIENCE_MAX])]]);
        }

        $events = $this->editableEvents($user, $regionalId, $ids);
        foreach ($events as $event) {
            if (! $this->usesAudience($event->eventType)) {
                throw ValidationException::withMessages(['selected' => [__('Só RCO, RMA, RLA e RLM têm público na lista de batismos.')]]);
            }
        }

        return $this->write($events, $user, $regionalId, function (Event $event) use ($text) {
            $before = (string) EventService::bulletinAudience($event);

            return $before === $text
                ? [[], [], []]
                : [['bulletin_audience' => $text], ['bulletin_audience' => $before === '' ? null : $before], ['bulletin_audience' => $text === '' ? null : $text]];
        });
    }

    /**
     * Estrutura e avisos. Cada chave ausente fica como está em cada evento.
     *
     * @param  list<int>  $ids
     * @param  array<string, mixed>  $changes
     */
    public function applyFields(User $user, int $regionalId, array $ids, array $changes): int
    {
        $changes = $this->normalizeChanges($regionalId, $changes);
        $groupIds = $changes['whatsapp_group_ids'] ?? null;
        unset($changes['whatsapp_group_ids']);
        if ($changes === [] && $groupIds === null) {
            throw ValidationException::withMessages(['changes' => [__('Escolha pelo menos uma coisa para mudar.')]]);
        }

        $events = $this->editableEvents($user, $regionalId, $ids);
        $plans = [];
        foreach ($events as $event) {
            $plans[$event->id] = $this->planFor($event, $changes);
        }

        return $this->write($events, $user, $regionalId, function (Event $event) use ($plans) {
            return $plans[$event->id];
        }, $groupIds);
    }

    /**
     * Valores finais do evento depois da mudança, com as mesmas regras do formulário.
     *
     * @param  array<string, mixed>  $changes
     * @return array{0: array<string, mixed>, 1: array<string, mixed>, 2: array<string, mixed>}
     */
    private function planFor(Event $event, array $changes): array
    {
        $flags = array_keys(self::STRUCTURE_FLAGS + self::MEAL_FLAGS + self::NOTICE_FLAGS);
        $fields = [...$flags, 'expected_attendees', 'other_materials_note', 'whatsapp_notice_template_id', 'report_color'];
        $current = [];
        foreach ($fields as $field) {
            $current[$field] = $event->getAttribute($field);
        }
        $next = array_merge($current, $changes);

        if (! $next['needs_meals']) {
            foreach (array_keys(self::MEAL_FLAGS) as $meal) {
                $next[$meal] = false;
            }
        }
        if (! $next['needs_other_materials']) {
            $next['other_materials_note'] = null;
        } elseif (trim((string) $next['other_materials_note']) === '') {
            throw ValidationException::withMessages(['changes' => [__('":title" precisa da especificação dos outros materiais. Escreva a especificação.', ['title' => $event->title])]]);
        }
        if (! $next['whatsapp_enabled']) {
            $next['whatsapp_notice_template_id'] = null;
        } elseif (! $next['whatsapp_notice_template_id']) {
            throw ValidationException::withMessages(['changes' => [__('":title" fica com o aviso no WhatsApp ligado e não tem modelo. Escolha o modelo do WhatsApp.', ['title' => $event->title])]]);
        }

        $update = $before = $after = [];
        foreach ($next as $field => $value) {
            $old = $current[$field];
            $same = in_array($field, $flags, true)
                ? (bool) $old === (bool) $value
                : (string) ($old ?? '') === (string) ($value ?? '');
            if ($same) {
                continue;
            }
            $update[$field] = $value;
            $before[$field] = $old;
            $after[$field] = $value;
        }

        return [$update, $before, $after];
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function normalizeChanges(int $regionalId, array $changes): array
    {
        $out = [];
        foreach (array_keys(self::STRUCTURE_FLAGS + self::MEAL_FLAGS + self::NOTICE_FLAGS) as $flag) {
            if (array_key_exists($flag, $changes)) {
                $out[$flag] = (bool) $changes[$flag];
            }
        }

        if (array_key_exists('expected_attendees', $changes)) {
            $value = $changes['expected_attendees'];
            if ($value !== null && (! is_numeric($value) || (int) $value < 0 || (int) $value > 500000 || (string) (int) $value !== trim((string) $value))) {
                throw ValidationException::withMessages(['changes' => [__('A previsão de participantes precisa ser um número de 0 a 500000.')]]);
            }
            $out['expected_attendees'] = $value === null ? null : (int) $value;
        }

        if (array_key_exists('other_materials_note', $changes)) {
            $note = trim((string) $changes['other_materials_note']);
            if (mb_strlen($note) > 2000) {
                throw ValidationException::withMessages(['changes' => [__('A especificação pode ter no máximo 2000 caracteres.')]]);
            }
            $out['other_materials_note'] = $note === '' ? null : $note;
        }

        if (array_key_exists('report_color', $changes)) {
            $color = $changes['report_color'];
            if ($color !== null && AgendaReportColors::normalize($color) === null) {
                throw ValidationException::withMessages(['changes' => [__('Cor do relatório inválida.')]]);
            }
            $out['report_color'] = $color;
        }

        if (array_key_exists('whatsapp_notice_template_id', $changes)) {
            $id = (int) $changes['whatsapp_notice_template_id'];
            if (! $this->templates($regionalId)->contains('id', $id)) {
                throw ValidationException::withMessages(['changes' => [__('Este modelo do WhatsApp não vale para a regional.')]]);
            }
            $out['whatsapp_notice_template_id'] = $id;
        }

        if (array_key_exists('whatsapp_group_ids', $changes)) {
            $ids = array_values(array_unique(array_map('intval', (array) $changes['whatsapp_group_ids'])));
            $valid = $this->groups($regionalId)->pluck('id')->all();
            if (array_diff($ids, $valid) !== []) {
                throw ValidationException::withMessages(['changes' => [__('Um dos grupos do aviso não é desta regional.')]]);
            }
            sort($ids);
            $out['whatsapp_group_ids'] = $ids;
        }

        return $out;
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Event>
     */
    private function editableEvents(User $user, int $regionalId, array $ids): Collection
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            throw ValidationException::withMessages(['selected' => [__('Selecione pelo menos um evento.')]]);
        }
        if (count($ids) > self::MAX_PER_BATCH) {
            throw ValidationException::withMessages(['selected' => [__('Altere no máximo :max eventos de cada vez.', ['max' => self::MAX_PER_BATCH])]]);
        }

        $events = Event::query()->with(['eventType', 'whatsappGroups:id'])->whereKey($ids)->get();
        if ($events->count() !== count($ids)) {
            throw ValidationException::withMessages(['selected' => [__('Alguns eventos já não existem. Atualize a busca.')]]);
        }

        foreach ($events as $event) {
            if ((int) $event->regional_id !== $regionalId || ! Gate::forUser($user)->allows('update', $event)) {
                throw new AuthorizationException(__('Sem permissão para alterar um dos eventos selecionados.'));
            }
            if ($event->is_occurrence || $event->parent_event_id !== null) {
                throw ValidationException::withMessages(['selected' => [__('Datas de uma série mudam pela série. Selecione o evento da série.')]]);
            }
        }

        return $events;
    }

    /**
     * @param  Collection<int, Event>  $events
     * @param  callable(Event): array{0: array<string, mixed>, 1: array<string, mixed>, 2: array<string, mixed>}  $plan
     * @param  list<int>|null  $groupIds
     */
    private function write(Collection $events, User $user, int $regionalId, callable $plan, ?array $groupIds = null): int
    {
        $changed = 0;
        DB::transaction(function () use ($events, $user, $regionalId, $plan, $groupIds, &$changed) {
            foreach ($events as $event) {
                [$update, $before, $after] = $plan($event);

                if ($groupIds !== null) {
                    $current = $event->whatsappGroups->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
                    if ($current !== $groupIds) {
                        $event->whatsappGroups()->sync($groupIds);
                        $before['whatsapp_group_ids'] = $current;
                        $after['whatsapp_group_ids'] = $groupIds;
                    }
                }
                if ($update !== []) {
                    $this->events->update($event, $update, $user);
                }
                if ($after === []) {
                    continue;
                }
                $changed++;

                activity()
                    ->causedBy($user)
                    ->performedOn($event)
                    ->event('event_bulk_edited')
                    ->withProperties([
                        'regional_id' => $regionalId,
                        'before' => $before,
                        'after' => $after,
                        'batch_size' => $events->count(),
                    ])
                    ->log('Evento alterado em lote');
            }
        });

        return $changed;
    }

    private function usesAudience(?EventType $type): bool
    {
        return $type !== null && in_array(
            BaptismListReportBuilder::sectionForType($type),
            BaptismListReportBuilder::INTRO_LIST_MEETING_SECTIONS,
            true,
        );
    }
}
