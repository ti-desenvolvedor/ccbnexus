<?php

namespace App\Services\Agenda;

use App\Exceptions\Agenda\AgendaRegionalContextRequired;
use App\Exceptions\Agenda\InvalidAgendaReadCriteria;
use App\Models\Event;
use App\Models\User;
use App\Services\OrganizationalContextService;
use App\Services\ScopedAccessService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

class AgendaReadQuery
{
    public const OCCURRENCE_LIMIT = 500;

    public const MAX_RANGE_DAYS = 62;

    /** Ano civil (inclui bissexto + folga de fuso no cruzamento half-open). */
    public const MAX_YEAR_RANGE_DAYS = 366;

    public function __construct(
        protected OrganizationalContextService $context,
        protected ScopedAccessService $scopedAccess,
    ) {}

    public function read(User $user, AgendaReadCriteria $criteria): AgendaReadResult
    {
        if (! $user->can('viewAny', Event::class)) {
            throw new AuthorizationException;
        }

        $this->assertCriteria($criteria);

        $regionalId = $this->context->activeRegionalId();
        if ($criteria->forPdf && $regionalId === null) {
            throw new AgendaRegionalContextRequired;
        }

        $includesDrafts = $user->isSuperAdmin() || $user->can('editar_evento');
        $range = $criteria->mode === AgendaReadCriteria::MODE_OCCURRENCES
            ? $this->range($criteria)
            : null;

        $query = $this->baseQuery($user, $criteria, $includesDrafts, $regionalId);

        if ($range !== null) {
            [$start, $end] = $range;
            $query->where('events.starts_at', '<', $end->format('Y-m-d H:i:s'))
                ->whereRaw('COALESCE(events.ends_at, events.starts_at) > ?', [$start->format('Y-m-d H:i:s')]);
        }

        if ($criteria->mode === AgendaReadCriteria::MODE_SERIES) {
            $perPage = $criteria->perPage ?? $user->resolvedListPerPage();
            $items = $query
                ->orderByDesc('events.starts_at')
                ->orderByDesc('events.id')
                ->paginate($perPage, ['events.*'], 'page', max(1, $criteria->page));

            return new AgendaReadResult(
                items: $items,
                mode: $criteria->mode,
                window: null,
                rangeStart: null,
                rangeEnd: null,
                regionalId: $regionalId,
                includesDrafts: $includesDrafts,
                truncated: false,
            );
        }

        [$start, $end] = $range;

        if ($criteria->perPage !== null) {
            $items = $query
                ->orderBy('events.starts_at')
                ->orderBy('events.id')
                ->paginate($criteria->perPage, ['events.*'], 'page', max(1, $criteria->page));

            return new AgendaReadResult(
                items: $items,
                mode: $criteria->mode,
                window: $criteria->window,
                rangeStart: $start,
                rangeEnd: $end,
                regionalId: $regionalId,
                includesDrafts: $includesDrafts,
                truncated: false,
            );
        }

        $rows = $query
            ->orderBy('events.starts_at')
            ->orderBy('events.id')
            ->limit(self::OCCURRENCE_LIMIT + 1)
            ->get();

        $truncated = $rows->count() > self::OCCURRENCE_LIMIT;

        return new AgendaReadResult(
            items: $truncated ? $rows->take(self::OCCURRENCE_LIMIT)->values() : $rows,
            mode: $criteria->mode,
            window: $criteria->window,
            rangeStart: $start,
            rangeEnd: $end,
            regionalId: $regionalId,
            includesDrafts: $includesDrafts,
            truncated: $truncated,
        );
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function range(AgendaReadCriteria $criteria): array
    {
        $this->assertCriteria($criteria);

        if ($criteria->window === AgendaReadCriteria::WINDOW_RANGE) {
            try {
                $start = Carbon::createFromFormat('!Y-m-d', (string) $criteria->from, config('app.timezone'));
                $end = Carbon::createFromFormat('!Y-m-d', (string) $criteria->until, config('app.timezone'))->addDay();
            } catch (\Throwable) {
                throw InvalidAgendaReadCriteria::period();
            }

            if ($end->lessThanOrEqualTo($start) || $start->diffInDays($end) > self::MAX_YEAR_RANGE_DAYS) {
                throw InvalidAgendaReadCriteria::period();
            }

            return [$start, $end];
        }

        try {
            $cursor = Carbon::parse($criteria->cursor, config('app.timezone'));
        } catch (\Throwable) {
            throw InvalidAgendaReadCriteria::period();
        }

        if ($criteria->window === AgendaReadCriteria::WINDOW_WEEK) {
            $start = $cursor->copy()->startOfWeek();
            $end = $start->copy()->addWeek();
        } elseif ($criteria->window === AgendaReadCriteria::WINDOW_DAYS15) {
            $start = $cursor->copy()->startOfDay();
            $end = $start->copy()->addDays(15);
        } elseif ($criteria->window === AgendaReadCriteria::WINDOW_YEAR) {
            $start = $cursor->copy()->startOfYear();
            $end = $start->copy()->addYear();
        } else {
            $start = $cursor->copy()->startOfMonth();
            $end = $start->copy()->addMonth();
        }

        $maxDays = $criteria->window === AgendaReadCriteria::WINDOW_YEAR
            ? self::MAX_YEAR_RANGE_DAYS
            : self::MAX_RANGE_DAYS;

        if ($start->diffInDays($end) > $maxDays) {
            throw InvalidAgendaReadCriteria::period();
        }

        return [$start, $end];
    }

    protected function assertCriteria(AgendaReadCriteria $criteria): void
    {
        if (! in_array($criteria->mode, [AgendaReadCriteria::MODE_OCCURRENCES, AgendaReadCriteria::MODE_SERIES], true)) {
            throw InvalidAgendaReadCriteria::period();
        }

        if ($criteria->channel !== '' && ! in_array($criteria->channel, AgendaReadCriteria::CHANNELS, true)) {
            throw InvalidAgendaReadCriteria::channel();
        }

        if ($criteria->forPdf && ($criteria->mode !== AgendaReadCriteria::MODE_OCCURRENCES || $criteria->window !== AgendaReadCriteria::WINDOW_MONTH)) {
            throw InvalidAgendaReadCriteria::period();
        }

        if ($criteria->mode === AgendaReadCriteria::MODE_SERIES) {
            return;
        }

        if (! in_array($criteria->window, [
            AgendaReadCriteria::WINDOW_WEEK,
            AgendaReadCriteria::WINDOW_DAYS15,
            AgendaReadCriteria::WINDOW_MONTH,
            AgendaReadCriteria::WINDOW_YEAR,
            AgendaReadCriteria::WINDOW_RANGE,
        ], true)) {
            throw InvalidAgendaReadCriteria::period();
        }

        if ($criteria->window === AgendaReadCriteria::WINDOW_RANGE) {
            if (! $criteria->from || ! $criteria->until) {
                throw InvalidAgendaReadCriteria::period();
            }

            return;
        }

        if ($criteria->cursor === null || $criteria->cursor === '') {
            throw InvalidAgendaReadCriteria::period();
        }
    }

    /**
     * @return Builder<Event>
     */
    protected function baseQuery(User $user, AgendaReadCriteria $criteria, bool $includesDrafts, ?int $regionalId): Builder
    {
        $allowed = ['published', 'pending_approval'];
        if ($includesDrafts) {
            $allowed[] = 'draft';
        }

        $query = Event::query()
            ->leftJoin('events as agenda_parents', 'events.parent_event_id', '=', 'agenda_parents.id')
            ->select('events.*')
            ->with([
                'regional:id,name',
                'eventType:id,name,slug',
                'location:id,name,city',
                'meetingRoom:id,name',
                'parent:id,status',
                'roleAssignments.roleTemplate:id,slug,name',
                'roleAssignments.user:id,name',
            ])
            ->whereNotIn('events.status', ['cancelled', 'rejected'])
            ->where(function (Builder $status) use ($allowed) {
                $status->where(function (Builder $standalone) use ($allowed) {
                    $standalone->whereNull('events.parent_event_id')
                        ->whereIn('events.status', $allowed);
                })->orWhere(function (Builder $child) use ($allowed) {
                    $child->whereNotNull('events.parent_event_id')
                        ->whereIn('agenda_parents.status', $allowed);
                });
            });

        if ($criteria->mode === AgendaReadCriteria::MODE_SERIES) {
            $query->where('events.is_occurrence', false)
                ->whereNull('events.parent_event_id');
        }

        if (! $user->isSuperAdmin()) {
            $this->scopedAccess->constrainEventsQuery($query, $user);
        }

        if ($regionalId !== null) {
            $query->where('events.regional_id', $regionalId);
        }

        $this->applySharedFilters($query, $criteria);

        return $query;
    }

    /**
     * @param  Builder<Event>  $query
     */
    protected function applySharedFilters(Builder $query, AgendaReadCriteria $criteria): void
    {
        if ($criteria->search !== '') {
            $query->where('events.title', 'like', '%'.$criteria->search.'%');
        }

        if ($criteria->eventTypeId) {
            $query->where('events.event_type_id', $criteria->eventTypeId);
        }

        // Evento regional = sem administração.
        $administrationId = $criteria->administrationId ?? 0;
        match ($criteria->scope) {
            'regional' => $query->whereNull('events.administration_id'),
            'administration' => $query->where('events.administration_id', $administrationId),
            'administration_regional' => $query->where(function (Builder $owner) use ($administrationId) {
                $owner->where('events.administration_id', $administrationId)
                    ->orWhereNull('events.administration_id');
            }),
            default => null,
        };

        if ($criteria->excludedEventIds !== []) {
            $excluded = array_values(array_map('intval', $criteria->excludedEventIds));
            $query->whereNotIn('events.id', $excluded)
                ->where(function (Builder $series) use ($excluded) {
                    $series->whereNull('events.parent_event_id')
                        ->orWhereNotIn('events.parent_event_id', $excluded);
                });
        }

        if ($criteria->hidePast) {
            $now = now();
            $query->where(function (Builder $upcoming) use ($criteria, $now) {
                $upcoming->whereRaw('COALESCE(events.ends_at, events.starts_at) > ?', [$now->format('Y-m-d H:i:s')]);
                if ($criteria->mode === AgendaReadCriteria::MODE_SERIES) {
                    $upcoming->orWhere(function (Builder $openSeries) use ($now) {
                        $openSeries->whereIn('events.recurrence_frequency', ['weekly', 'monthly_nth', 'yearly'])
                            ->where(function (Builder $until) use ($now) {
                                $until->whereNull('events.recurrence_until')
                                    ->orWhereDate('events.recurrence_until', '>=', $now->toDateString());
                            });
                    });
                }
            });
        }

        if ($criteria->channel === 'bulletin') {
            $query->where('events.include_on_baptism_list', true);
        } elseif ($criteria->channel === 'whatsapp') {
            $query->where('events.whatsapp_enabled', true);
        } elseif ($criteria->channel === 'bulletin_only') {
            $query->where('events.include_on_baptism_list', true)
                ->where('events.whatsapp_enabled', false);
        } elseif ($criteria->channel === 'whatsapp_only') {
            $query->where('events.whatsapp_enabled', true)
                ->where('events.include_on_baptism_list', false);
        }

        if (in_array($criteria->status, ['draft', 'pending_approval', 'published', 'cancelled', 'rejected'], true)) {
            $query->where(function (Builder $status) use ($criteria) {
                $status->where(function (Builder $standalone) use ($criteria) {
                    $standalone->whereNull('events.parent_event_id')
                        ->where('events.status', $criteria->status);
                })->orWhere(function (Builder $child) use ($criteria) {
                    $child->whereNotNull('events.parent_event_id')
                        ->where('agenda_parents.status', $criteria->status)
                        ->whereNotIn('events.status', ['cancelled', 'rejected']);
                });
            });
        }
    }
}
