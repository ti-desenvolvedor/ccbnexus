<?php

namespace App\Services;

use App\Mail\BaptismListApprovalOutcomeMail;
use App\Mail\BaptismListApprovalRequestMail;
use App\Models\BaptismListReport;
use App\Models\SystemMessage;
use App\Models\SystemMessageRecipient;
use App\Models\User;
use App\Services\Messaging\SystemMessageService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Pede por e-mail a verificação e a aprovação de uma revisão da lista de batismos.
 * Destinatários são só pessoas da regional da lista a quem a policy já permite verificar ou aprovar.
 */
class BaptismListApprovalRequester
{
    public const MAX_SENDS = 3;

    public const DECAY_SECONDS = 600;

    public const HISTORY_LIMIT = 10;

    public function __construct(private SystemMessageService $messages) {}

    /**
     * @return array{approvers: Collection<int, User>, verifiers: Collection<int, User>}
     */
    public function eligibleRecipients(BaptismListReport $report, User $sender): array
    {
        $candidates = $this->regionalCandidates((int) $report->regional_id, $sender->id);

        $approvers = collect();
        $verifiers = collect();
        foreach ($candidates as $candidate) {
            $gate = Gate::forUser($candidate);
            if ($gate->allows('approve', $report)) {
                $approvers->push($candidate);
            } elseif ($gate->allows('check', $report)) {
                $verifiers->push($candidate);
            }
        }

        return ['approvers' => $approvers->values(), 'verifiers' => $verifiers->values()];
    }

    /**
     * Pessoas com e-mail lotadas na regional (direto, por administração ou por casa de oração).
     *
     * @return Collection<int, User>
     */
    public function regionalCandidates(int $regionalId, ?int $exceptUserId = null): Collection
    {
        return User::query()
            ->when($exceptUserId, fn (Builder $q) => $q->whereKeyNot($exceptUserId))
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->where(function (Builder $q) use ($regionalId) {
                $q->where('regional_id', $regionalId)
                    ->orWhereHas('administration', fn (Builder $a) => $a->where('regional_id', $regionalId))
                    ->orWhereHas('prayerHouse.administration', fn (Builder $a) => $a->where('regional_id', $regionalId));
            })
            ->with(['roles.permissions', 'permissions', 'administration', 'prayerHouse.administration'])
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  list<int|string>  $recipientIds
     * @return array{sent: int, failed: int}
     */
    public function send(BaptismListReport $report, User $sender, array $recipientIds, ?string $note, ?int $activeRegionalId): array
    {
        if ($activeRegionalId === null || (int) $activeRegionalId !== (int) $report->regional_id) {
            throw new AuthorizationException;
        }
        if (! Gate::forUser($sender)->allows('requestApproval', $report)) {
            throw new AuthorizationException;
        }

        $note = trim((string) $note);
        if (mb_strlen($note) > 500) {
            throw ValidationException::withMessages(['approvalNote' => [__('A mensagem pode ter até 500 caracteres.')]]);
        }

        $eligible = $this->eligibleRecipients($report, $sender);
        $pool = $eligible['approvers']->concat($eligible['verifiers'])->keyBy('id');
        $wanted = collect($recipientIds)->map(fn ($id) => (int) $id)->unique();
        $recipients = $wanted->map(fn (int $id) => $pool->get($id))->filter()->values();

        if ($recipients->count() !== $wanted->count()) {
            throw new AuthorizationException;
        }
        if ($recipients->isEmpty()) {
            throw ValidationException::withMessages(['approvalRecipients' => [__('Escolha pelo menos uma pessoa com perfil de aprovação.')]]);
        }

        $limiterKey = 'baptism-approval-request:'.$report->id.':'.$sender->id;
        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_SENDS)) {
            throw ValidationException::withMessages(['approvalRecipients' => [__('Muitos envios seguidos. Tente de novo em :min minutos.', [
                'min' => max(1, (int) ceil(RateLimiter::availableIn($limiterKey) / 60)),
            ])]]);
        }
        RateLimiter::hit($limiterKey, self::DECAY_SECONDS);

        $report->loadMissing('regional');
        $approverIds = $eligible['approvers']->pluck('id')->all();
        $url = route('secretaria.baptism-list', ['lista' => $report->id]);
        $summary = $this->summary($report);

        $sent = collect();
        $failed = collect();
        foreach ($recipients as $recipient) {
            try {
                Mail::send(new BaptismListApprovalRequestMail(
                    email: $recipient->email,
                    name: $recipient->name,
                    senderName: $sender->name,
                    canApprove: in_array($recipient->id, $approverIds, true),
                    regionalName: (string) $report->regional?->name,
                    summary: $summary,
                    note: $note !== '' ? $note : null,
                    actionUrl: $url,
                ));
                $sent->push($recipient);
            } catch (Throwable $e) {
                report($e);
                $failed->push($recipient);
            }
        }

        $this->mirrorInbox(
            $report,
            $sender,
            __('Lista de batismos aguardando sua verificação'),
            __(':sender pediu a verificação e aprovação da lista de :date (R:rev). Abra em Secretaria › Lista de Batismos e Diversos.', [
                'sender' => $sender->name,
                'date' => $summary['issue_date'],
                'rev' => $summary['revision'],
            ]).($note !== '' ? "\n\n".$note : ''),
            ['type' => 'baptism_list_approval_request', 'url' => $url],
            $sent,
            $failed,
        );

        $this->record($report, $sender, $sent, $failed, $note);

        return ['sent' => $sent->count(), 'failed' => $failed->count()];
    }

    /**
     * Avisa quem pediu a aprovação que a lista foi aprovada ou reprovada.
     */
    public function notifyOutcome(BaptismListReport $report, User $actor, bool $approved, ?string $reason = null): void
    {
        $requesterIds = collect($report->meta['approval_requests'] ?? [])
            ->pluck('requested_by')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->reject(fn (int $id) => $id === (int) $actor->id);

        if ($requesterIds->isEmpty()) {
            return;
        }

        $report->loadMissing('regional');
        $summary = $this->summary($report);
        $url = route('secretaria.baptism-list', ['lista' => $report->id]);
        $requesters = User::query()->whereKey($requesterIds->all())->whereNotNull('email')->get();

        $sent = collect();
        $failed = collect();
        foreach ($requesters as $requester) {
            try {
                Mail::send(new BaptismListApprovalOutcomeMail(
                    email: $requester->email,
                    name: $requester->name,
                    actorName: $actor->name,
                    approved: $approved,
                    reason: $reason,
                    regionalName: (string) $report->regional?->name,
                    summary: $summary,
                    actionUrl: $url,
                ));
                $sent->push($requester);
            } catch (Throwable $e) {
                report($e);
                $failed->push($requester);
            }
        }

        $this->mirrorInbox(
            $report,
            $actor,
            $approved ? __('Lista de batismos aprovada') : __('Lista de batismos reprovada'),
            $approved
                ? __(':actor aprovou a lista de :date (R:rev).', ['actor' => $actor->name, 'date' => $summary['issue_date'], 'rev' => $summary['revision']])
                : __(':actor reprovou a lista de :date (R:rev). Ajuste: :reason', ['actor' => $actor->name, 'date' => $summary['issue_date'], 'rev' => $summary['revision'], 'reason' => (string) $reason]),
            ['type' => 'baptism_list_approval_outcome', 'approved' => $approved, 'url' => $url],
            $sent,
            $failed,
        );
    }

    /**
     * @return array{issue_date: string, revision: string, period: string, visible_items: int, checks: int}
     */
    public function summary(BaptismListReport $report): array
    {
        $period = $report->period_start && $report->period_end
            ? $report->period_start->format('d/m/Y').' a '.$report->period_end->format('d/m/Y')
            : '';

        return [
            'issue_date' => $report->issue_date->format('d/m/Y'),
            'revision' => sprintf('%02d', $report->revision),
            'period' => $period,
            'visible_items' => $report->items()->where('is_visible', true)->count(),
            'checks' => $report->checks()->count(),
        ];
    }

    /**
     * @param  Collection<int, User>  $sent
     * @param  Collection<int, User>  $failed
     */
    private function mirrorInbox(BaptismListReport $report, User $actor, string $subject, string $body, array $meta, Collection $sent, Collection $failed): void
    {
        foreach ([[$sent, SystemMessageRecipient::STATUS_SENT], [$failed, SystemMessageRecipient::STATUS_FAILED]] as [$group, $status]) {
            if ($group->isEmpty()) {
                continue;
            }
            try {
                $this->messages->publish([
                    'kind' => SystemMessage::KIND_MESSAGE,
                    'subject' => $subject,
                    'body' => $body,
                    'regional_id' => $report->regional_id,
                    'created_by' => $actor->id,
                    'source' => $report,
                    'meta' => $meta,
                    'email_status' => $status,
                    'whatsapp_status' => SystemMessageRecipient::STATUS_SKIPPED,
                ], $group);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    /**
     * @param  Collection<int, User>  $sent
     * @param  Collection<int, User>  $failed
     */
    private function record(BaptismListReport $report, User $sender, Collection $sent, Collection $failed, string $note): void
    {
        DB::transaction(function () use ($report, $sender, $sent, $failed, $note) {
            $locked = BaptismListReport::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();
            $meta = $locked->meta ?? [];
            $history = is_array($meta['approval_requests'] ?? null) ? $meta['approval_requests'] : [];
            $history[] = [
                'requested_by' => $sender->id,
                'at' => now()->toIso8601String(),
                'sent_to' => $sent->pluck('id')->all(),
                'failed_to' => $failed->pluck('id')->all(),
                'note' => $note !== '' ? $note : null,
            ];
            $meta['approval_requests'] = array_slice($history, -self::HISTORY_LIMIT);
            $locked->forceFill(['meta' => $meta])->saveQuietly();
        });

        activity()
            ->performedOn($report)
            ->causedBy($sender)
            ->event('approval_requested')
            ->withProperties([
                'revision' => $report->revision,
                'regional_id' => $report->regional_id,
                'sent_to' => $sent->pluck('id')->all(),
                'failed_to' => $failed->pluck('id')->all(),
            ])
            ->log('Aprovação da lista de batismos pedida por e-mail');
    }
}
