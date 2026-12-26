<?php

namespace App\Services\Agenda;

use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Busca, deteção de duplicados e exclusão definitiva de eventos da regional ativa.
 * Datas de uma série não entram: a série as recriaria ao ser salva.
 */
class EventBulkDeletion
{
    public const MAX_RESULTS = 300;

    public const MAX_PER_BATCH = 200;

    /**
     * @return Collection<int, Event>
     */
    public function search(int $regionalId, string $term, ?int $eventTypeId, Carbon $from, Carbon $to): Collection
    {
        $term = trim($term);

        return $this->baseQuery($regionalId, $from, $to)
            ->where('is_occurrence', false)
            ->when($eventTypeId, fn (Builder $q) => $q->where('event_type_id', $eventTypeId))
            ->when($term !== '', fn (Builder $q) => $q->where(function (Builder $match) use ($term) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                $match->where('title', 'like', $like)
                    ->orWhereHas('location', fn (Builder $location) => $location->where('name', 'like', $like));
            }))
            ->withCount('occurrences')
            ->orderBy('starts_at')
            ->limit(self::MAX_RESULTS)
            ->get();
    }

    /**
     * Mesma regional, mesmo dia e hora, mesmo tipo e mesmo local (ou mesmo título quando não há local).
     * Em cada grupo fica o evento que faz parte de uma série ou, sem série, o cadastrado primeiro.
     *
     * @return list<array{key: string, keep: Event, extras: list<Event>, events: list<Event>}>
     */
    public function duplicates(int $regionalId, Carbon $from, Carbon $to): array
    {
        $events = $this->baseQuery($regionalId, $from, $to)
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->withCount('occurrences')
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();

        return $events
            ->groupBy(fn (Event $event) => $this->duplicateKey($event))
            ->filter(fn (Collection $group) => $group->count() > 1)
            ->map(function (Collection $group, string $key) {
                $single = fn (Event $event) => $this->deletable($event) && ! $this->isSeries($event);
                $keep = $group->first(fn (Event $event) => ! $single($event)) ?? $group->first();
                $extras = $group->reject(fn (Event $event) => $event->is($keep) || ! $single($event))->values();

                return [
                    'key' => $key,
                    'keep' => $keep,
                    'extras' => $extras->all(),
                    'events' => $group->values()->all(),
                ];
            })
            ->filter(fn (array $group) => $group['extras'] !== [])
            ->values()
            ->all();
    }

    public function deletable(Event $event): bool
    {
        return ! $event->is_occurrence && $event->parent_event_id === null;
    }

    public function isSeries(Event $event): bool
    {
        return (int) ($event->occurrences_count ?? 0) > 0
            || ! in_array((string) $event->recurrence_frequency, ['', 'none'], true);
    }

    /**
     * @param  list<int>  $ids
     */
    public function delete(User $user, int $regionalId, array $ids, string $reason): int
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw ValidationException::withMessages(['reason' => [__('Escreva o motivo da exclusão (pelo menos 5 caracteres).')]]);
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            throw ValidationException::withMessages(['selected' => [__('Selecione pelo menos um evento.')]]);
        }
        if (count($ids) > self::MAX_PER_BATCH) {
            throw ValidationException::withMessages(['selected' => [__('Exclua no máximo :max eventos de cada vez.', ['max' => self::MAX_PER_BATCH])]]);
        }

        $events = Event::query()
            ->with(['eventType:id,name', 'location:id,name'])
            ->withCount('occurrences')
            ->whereKey($ids)
            ->get();

        if ($events->count() !== count($ids)) {
            throw ValidationException::withMessages(['selected' => [__('Alguns eventos já não existem. Atualize a busca.')]]);
        }

        foreach ($events as $event) {
            if ((int) $event->regional_id !== $regionalId || ! Gate::forUser($user)->allows('delete', $event)) {
                throw new AuthorizationException(__('Sem permissão para excluir um dos eventos selecionados.'));
            }
            if (! $this->deletable($event)) {
                throw ValidationException::withMessages(['selected' => [__('Datas de uma série não são excluídas aqui. Use "Cancelar esta data" na agenda.')]]);
            }
        }

        DB::transaction(function () use ($events, $user, $reason, $regionalId) {
            foreach ($events as $event) {
                activity()
                    ->causedBy($user)
                    ->performedOn($event)
                    ->event('bulk_deleted')
                    ->withProperties([
                        'reason' => $reason,
                        'regional_id' => $regionalId,
                        'title' => $event->title,
                        'starts_at' => $event->starts_at?->toIso8601String(),
                        'event_type' => $event->eventType?->name,
                        'location' => $event->location?->name,
                        'status' => $event->status,
                        'series_dates_removed' => (int) $event->occurrences_count,
                        'batch_size' => $events->count(),
                    ])
                    ->log('Evento excluído em lote');

                $event->delete();
            }
        });

        return $events->count();
    }

    protected function baseQuery(int $regionalId, Carbon $from, Carbon $to): Builder
    {
        return Event::query()
            ->with(['eventType:id,name', 'location:id,name,city', 'creator:id,name'])
            ->where('regional_id', $regionalId)
            ->whereBetween('starts_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);
    }

    protected function duplicateKey(Event $event): string
    {
        $place = $event->location_id
            ? 'l'.$event->location_id
            : 't'.Str::of((string) $event->title)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim();

        return implode('|', [
            $event->starts_at?->format('Y-m-d H:i') ?? '',
            (int) $event->event_type_id,
            $place,
        ]);
    }
}
