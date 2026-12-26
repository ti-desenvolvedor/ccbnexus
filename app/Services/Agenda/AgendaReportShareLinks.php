<?php

namespace App\Services\Agenda;

use App\Models\AgendaReport;
use App\Models\AgendaReportShareLink;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Links públicos do relatório da agenda.
 * O de prévia mostra sempre a revisão mais recente do ano; o de aprovada, a última revisão aprovada.
 */
class AgendaReportShareLinks
{
    public const VALID_DAYS = 7;

    public const TOKEN_LENGTH = 48;

    /**
     * @return Collection<string, AgendaReportShareLink>
     */
    public function activeFor(int $regionalId, int $year, ?int $administrationId = null): Collection
    {
        return AgendaReportShareLink::query()
            ->active()
            ->where('regional_id', $regionalId)
            ->where('year', $year)
            ->when(
                $administrationId === null,
                fn ($query) => $query->whereNull('administration_id'),
                fn ($query) => $query->where('administration_id', $administrationId),
            )
            ->latest('id')
            ->get()
            ->unique('kind')
            ->keyBy('kind');
    }

    public function create(AgendaReport $report, User $user, string $kind, ?int $activeRegionalId): AgendaReportShareLink
    {
        $this->assertActor($report, $user, $activeRegionalId);
        if (! in_array($kind, AgendaReportShareLink::KINDS, true)) {
            throw ValidationException::withMessages(['shareLink' => [__('Tipo de link inválido.')]]);
        }
        if ($kind === AgendaReportShareLink::KIND_APPROVED
            && ! AgendaReportReview::latestApproved((int) $report->regional_id, $report->year, $report->administration_id)) {
            throw ValidationException::withMessages(['shareLink' => [__('Ainda não há revisão aprovada deste ano.')]]);
        }

        $existing = $this->activeFor((int) $report->regional_id, $report->year, $report->administration_id)->get($kind);
        if ($existing) {
            return $existing;
        }

        $token = Str::random(self::TOKEN_LENGTH);
        $link = AgendaReportShareLink::query()->create([
            'regional_id' => $report->regional_id,
            'administration_id' => $report->administration_id,
            'year' => $report->year,
            'agenda_report_id' => $report->id,
            'kind' => $kind,
            'token_hash' => AgendaReportShareLink::hashToken($token),
            'token' => $token,
            'expires_at' => now()->addDays(self::VALID_DAYS),
            'created_by' => $user->id,
        ]);

        $this->log($report, $user, $link, 'agenda_share_link_created', 'Link público do relatório da agenda criado');

        return $link;
    }

    public function renew(AgendaReport $report, int $linkId, User $user, ?int $activeRegionalId): AgendaReportShareLink
    {
        $this->assertActor($report, $user, $activeRegionalId);
        $link = $this->ownedActiveLink($report, $linkId);
        $link->update(['expires_at' => now()->addDays(self::VALID_DAYS)]);
        $this->log($report, $user, $link, 'agenda_share_link_renewed', 'Link público do relatório da agenda renovado');

        return $link;
    }

    public function revoke(AgendaReport $report, int $linkId, User $user, ?int $activeRegionalId): void
    {
        $this->assertActor($report, $user, $activeRegionalId);
        $link = $this->ownedActiveLink($report, $linkId);
        $link->update(['revoked_at' => now(), 'revoked_by' => $user->id]);
        $this->log($report, $user, $link, 'agenda_share_link_revoked', 'Link público do relatório da agenda revogado');
    }

    public function resolve(string $token): ?AgendaReportShareLink
    {
        if (strlen($token) !== self::TOKEN_LENGTH || ! ctype_alnum($token)) {
            return null;
        }

        $link = AgendaReportShareLink::query()
            ->where('token_hash', AgendaReportShareLink::hashToken($token))
            ->first();

        return $link && $link->isActive() ? $link : null;
    }

    public function reportFor(AgendaReportShareLink $link): ?AgendaReport
    {
        if ($link->kind === AgendaReportShareLink::KIND_APPROVED) {
            return AgendaReportReview::latestApproved((int) $link->regional_id, $link->year, $link->administration_id);
        }

        return AgendaReport::query()
            ->forScope((int) $link->regional_id, $link->year, $link->administration_id)
            ->orderByDesc('revision')
            ->first();
    }

    /**
     * Conta toda abertura; o activity log guarda no máximo uma por hora para cada visitante.
     */
    public function recordView(AgendaReportShareLink $link, AgendaReport $report, ?string $ip): void
    {
        AgendaReportShareLink::query()->whereKey($link->id)->update([
            'views_count' => DB::raw('views_count + 1'),
            'last_viewed_at' => now(),
        ]);

        $visitor = hash('sha256', $link->id.'|'.($ip ?? ''));
        if (! Cache::add('agenda-share-view:'.$visitor, true, now()->addHour())) {
            return;
        }

        activity()
            ->performedOn($report)
            ->event('agenda_share_link_viewed')
            ->withProperties([
                'share_link_id' => $link->id,
                'kind' => $link->kind,
                'revision' => $report->revision,
                'regional_id' => $report->regional_id,
            ])
            ->log('Link público do relatório da agenda aberto');
    }

    protected function ownedActiveLink(AgendaReport $report, int $linkId): AgendaReportShareLink
    {
        $link = AgendaReportShareLink::query()->active()->whereKey($linkId)->first();
        if (! $link
            || (int) $link->regional_id !== (int) $report->regional_id
            || (int) $link->administration_id !== (int) $report->administration_id
            || $link->year !== $report->year) {
            throw new AuthorizationException;
        }

        return $link;
    }

    protected function assertActor(AgendaReport $report, User $user, ?int $activeRegionalId): void
    {
        if ($activeRegionalId === null || $activeRegionalId !== (int) $report->regional_id) {
            throw new AuthorizationException;
        }
        if (! Gate::forUser($user)->allows('share', $report)) {
            throw new AuthorizationException;
        }
    }

    protected function log(AgendaReport $report, User $user, AgendaReportShareLink $link, string $event, string $description): void
    {
        activity()
            ->performedOn($report)
            ->causedBy($user)
            ->event($event)
            ->withProperties([
                'share_link_id' => $link->id,
                'kind' => $link->kind,
                'expires_at' => $link->expires_at->toIso8601String(),
                'year' => $report->year,
                'revision' => $report->revision,
                'regional_id' => $report->regional_id,
                'administration_id' => $report->administration_id,
            ])
            ->log($description);
    }
}
