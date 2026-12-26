<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;
use App\Models\WhatsAppNotice;
use App\Models\WhatsAppNoticeTemplate;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Fila operacional de avisos WhatsApp: eventos pai com WhatsApp ativo,
 * escopo regional e último aviso por evento.
 */
class WhatsAppNoticeQueueQuery
{
    public function paginate(
        User $user,
        ?int $regionalId,
        WhatsAppNoticeQueueCriteria $criteria,
        int $perPage,
        ?CarbonInterface $now = null,
    ): LengthAwarePaginator {
        return $this->eventsQuery($user, $regionalId, $criteria, $now)
            ->paginate($perPage);
    }

    /**
     * @return Builder<Event>
     */
    public function eventsQuery(
        User $user,
        ?int $regionalId,
        WhatsAppNoticeQueueCriteria $criteria,
        ?CarbonInterface $now = null,
    ): Builder {
        $nowSql = ($now ?? now())->format('Y-m-d H:i:s');

        $query = Event::query()
            ->with([
                'regional:id,name',
                'eventType:id,name',
                'latestWhatsAppNotice.sender:id,name',
            ])
            ->withMin([
                'occurrences as next_open_starts_at' => function (Builder $occurrence) use ($nowSql) {
                    $occurrence->whereNotIn('status', ['cancelled', 'rejected'])
                        ->whereRaw('COALESCE(ends_at, starts_at) > ?', [$nowSql]);
                },
            ], 'starts_at')
            ->where('is_occurrence', false)
            ->whereNull('parent_event_id')
            ->where('whatsapp_enabled', true)
            ->whereNotIn('status', ['cancelled', 'rejected']);

        if (! $user->isSuperAdmin()) {
            $ids = $user->accessibleRegionalIds();
            $query->whereIn('regional_id', $ids === [] ? [-1] : $ids);
        }

        if ($regionalId) {
            $query->where('regional_id', $regionalId);
        }

        $search = trim($criteria->search);
        if ($search !== '') {
            $query->where('title', 'like', '%'.$search.'%');
        }

        if ($criteria->hidePast) {
            // Pai ainda no futuro, ou série com alguma ocorrência ainda aberta.
            // Série com até no fim do ano, mas sem data futura, sai da fila padrão.
            $query->where(function (Builder $upcoming) use ($nowSql) {
                $upcoming->whereRaw('COALESCE(ends_at, starts_at) > ?', [$nowSql])
                    ->orWhereHas('occurrences', function (Builder $occurrence) use ($nowSql) {
                        $occurrence->whereNotIn('status', ['cancelled', 'rejected'])
                            ->whereRaw('COALESCE(ends_at, starts_at) > ?', [$nowSql]);
                    });
            });
        }

        $sendStatus = $criteria->sendStatus;
        if ($sendStatus === WhatsAppNoticeQueueCriteria::SEND_SENT) {
            $query->whereHas('latestWhatsAppNotice', function (Builder $notice) {
                $notice->where('status', WhatsAppNotice::STATUS_SENT_MANUAL);
            });
        } elseif ($sendStatus === WhatsAppNoticeQueueCriteria::SEND_PENDING) {
            $query->where(function (Builder $pending) {
                $pending->whereDoesntHave('latestWhatsAppNotice')
                    ->orWhereHas('latestWhatsAppNotice', function (Builder $notice) {
                        $notice->where('status', WhatsAppNotice::STATUS_DRAFT);
                    });
            });
        }

        return $query->orderByRaw(
            'COALESCE((
                select min(wa_occ.starts_at) from events as wa_occ
                where wa_occ.parent_event_id = events.id
                  and wa_occ.is_occurrence = 1
                  and wa_occ.status not in (\'cancelled\', \'rejected\')
                  and COALESCE(wa_occ.ends_at, wa_occ.starts_at) > ?
            ), events.starts_at) asc',
            [$nowSql]
        )->orderBy('events.id');
    }

    /**
     * @return Collection<int, WhatsAppNotice>
     */
    public function historyForEvent(Event $event, int $limit = 10): Collection
    {
        return WhatsAppNotice::query()
            ->with('sender:id,name')
            ->where('event_id', $event->id)
            ->where(function (Builder $scope) use ($event) {
                $scope->where('regional_id', $event->regional_id)
                    ->orWhereNull('regional_id');
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, WhatsAppNoticeTemplate>
     */
    public function templatesFor(User $user, ?int $regionalId): Collection
    {
        $templatesQuery = WhatsAppNoticeTemplate::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name');

        if (! $user->isSuperAdmin()) {
            $ids = $user->accessibleRegionalIds();
            $templatesQuery->where(function ($q) use ($ids) {
                $q->whereIn('regional_id', $ids === [] ? [-1] : $ids)->orWhereNull('regional_id');
            });
        }

        if ($regionalId) {
            $templatesQuery->where(function ($q) use ($regionalId) {
                $q->where('regional_id', $regionalId)->orWhereNull('regional_id');
            });
        }

        return $templatesQuery->get();
    }
}
