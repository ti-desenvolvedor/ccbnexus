<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\BaptismListShareLink;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Links públicos de revisão da lista de batismos.
 * O link de prévia mostra sempre a revisão mais recente da data; o de aprovada, a última revisão aprovada.
 */
class BaptismListShareLinks
{
    public const VALID_DAYS = 7;

    /** Prazos que o link da versão aprovada aceita; o primeiro é o padrão. */
    public const APPROVED_DAYS = [30, 15];

    public const TOKEN_LENGTH = 48;

    public static function validDays(string $kind, ?int $days = null): int
    {
        if ($kind !== BaptismListShareLink::KIND_APPROVED) {
            return self::VALID_DAYS;
        }
        if ($days === null) {
            return self::APPROVED_DAYS[0];
        }
        if (! in_array($days, self::APPROVED_DAYS, true)) {
            throw ValidationException::withMessages(['shareLink' => [__('Prazo do link inválido.')]]);
        }

        return $days;
    }

    /**
     * @return Collection<string, BaptismListShareLink>
     */
    public function activeFor(BaptismListReport $report): Collection
    {
        return BaptismListShareLink::query()
            ->active()
            ->where('regional_id', $report->regional_id)
            ->whereDate('issue_date', $report->issue_date->toDateString())
            ->latest('id')
            ->get()
            ->unique('kind')
            ->keyBy('kind');
    }

    public function create(BaptismListReport $report, User $user, string $kind, ?int $activeRegionalId, ?int $days = null): BaptismListShareLink
    {
        $this->assertActor($report, $user, $activeRegionalId);
        if (! in_array($kind, BaptismListShareLink::KINDS, true)) {
            throw ValidationException::withMessages(['shareLink' => [__('Tipo de link inválido.')]]);
        }
        $days = self::validDays($kind, $days);
        if ($kind === BaptismListShareLink::KIND_APPROVED
            && ! self::approvedRevision((int) $report->regional_id, $report->issue_date->toDateString())) {
            throw ValidationException::withMessages(['shareLink' => [__('Ainda não há revisão aprovada desta lista.')]]);
        }

        $existing = $this->activeFor($report)->get($kind);
        if ($existing) {
            return $existing;
        }

        $token = Str::random(self::TOKEN_LENGTH);
        $link = BaptismListShareLink::query()->create([
            'regional_id' => $report->regional_id,
            'issue_date' => $report->issue_date->toDateString(),
            'baptism_list_report_id' => $report->id,
            'kind' => $kind,
            'token_hash' => BaptismListShareLink::hashToken($token),
            'token' => $token,
            'expires_at' => now()->addDays($days),
            'created_by' => $user->id,
        ]);

        $this->log($report, $user, $link, 'share_link_created', 'Link público de revisão criado', $days);

        return $link;
    }

    public function renew(BaptismListReport $report, int $linkId, User $user, ?int $activeRegionalId, ?int $days = null): BaptismListShareLink
    {
        $this->assertActor($report, $user, $activeRegionalId);
        $link = $this->ownedActiveLink($report, $linkId);
        $days = self::validDays($link->kind, $days);
        $link->update(['expires_at' => now()->addDays($days)]);
        $this->log($report, $user, $link, 'share_link_renewed', 'Link público de revisão renovado', $days);

        return $link;
    }

    public function revoke(BaptismListReport $report, int $linkId, User $user, ?int $activeRegionalId): void
    {
        $this->assertActor($report, $user, $activeRegionalId);
        $link = $this->ownedActiveLink($report, $linkId);
        $link->update(['revoked_at' => now(), 'revoked_by' => $user->id]);
        $this->log($report, $user, $link, 'share_link_revoked', 'Link público de revisão revogado');
    }

    public function resolve(string $token): ?BaptismListShareLink
    {
        if (strlen($token) !== self::TOKEN_LENGTH || ! ctype_alnum($token)) {
            return null;
        }

        $link = BaptismListShareLink::query()
            ->where('token_hash', BaptismListShareLink::hashToken($token))
            ->first();

        return $link && $link->isActive() ? $link : null;
    }

    public function reportFor(BaptismListShareLink $link): ?BaptismListReport
    {
        $date = $link->issue_date->toDateString();
        $report = $link->kind === BaptismListShareLink::KIND_APPROVED
            ? self::approvedRevision((int) $link->regional_id, $date)
            : BaptismListReport::query()
                ->where('regional_id', $link->regional_id)
                ->whereDate('issue_date', $date)
                ->orderByDesc('revision')
                ->first();

        if ($report) {
            app(BaptismListPastDates::class)->prune($report);
        }

        return $report?->load(['items', 'regional']);
    }

    /**
     * Conta toda abertura; o activity log guarda no máximo uma por hora para cada visitante.
     */
    public function recordView(BaptismListShareLink $link, BaptismListReport $report, ?string $ip): void
    {
        BaptismListShareLink::query()->whereKey($link->id)->update([
            'views_count' => DB::raw('views_count + 1'),
            'last_viewed_at' => now(),
        ]);

        $visitor = hash('sha256', $link->id.'|'.($ip ?? ''));
        if (! Cache::add('baptism-share-view:'.$visitor, true, now()->addHour())) {
            return;
        }

        activity()
            ->performedOn($report)
            ->event('share_link_viewed')
            ->withProperties([
                'share_link_id' => $link->id,
                'kind' => $link->kind,
                'revision' => $report->revision,
                'regional_id' => $report->regional_id,
            ])
            ->log('Link público de revisão aberto');
    }

    public static function approvedRevision(int $regionalId, string $issueDate): ?BaptismListReport
    {
        return BaptismListReport::query()
            ->where('regional_id', $regionalId)
            ->whereDate('issue_date', $issueDate)
            ->where('status', BaptismListReport::STATUS_READY)
            ->whereNotNull('meta->publication->approved_by')
            ->orderByDesc('revision')
            ->first();
    }

    protected function ownedActiveLink(BaptismListReport $report, int $linkId): BaptismListShareLink
    {
        $link = BaptismListShareLink::query()->active()->whereKey($linkId)->first();
        if (! $link
            || (int) $link->regional_id !== (int) $report->regional_id
            || $link->issue_date->toDateString() !== $report->issue_date->toDateString()) {
            throw new AuthorizationException;
        }

        return $link;
    }

    protected function assertActor(BaptismListReport $report, User $user, ?int $activeRegionalId): void
    {
        if ($activeRegionalId === null || (int) $activeRegionalId !== (int) $report->regional_id) {
            throw new AuthorizationException;
        }
        if (! Gate::forUser($user)->allows('share', $report)) {
            throw new AuthorizationException;
        }
    }

    protected function log(BaptismListReport $report, User $user, BaptismListShareLink $link, string $event, string $description, ?int $days = null): void
    {
        activity()
            ->performedOn($report)
            ->causedBy($user)
            ->event($event)
            ->withProperties(array_filter([
                'share_link_id' => $link->id,
                'kind' => $link->kind,
                'expires_at' => $link->expires_at->toIso8601String(),
                'valid_days' => $days,
                'revision' => $report->revision,
                'regional_id' => $report->regional_id,
            ], fn ($value) => $value !== null))
            ->log($description);
    }
}
