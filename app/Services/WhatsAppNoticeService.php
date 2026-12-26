<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;
use App\Models\WhatsAppNotice;
use App\Models\WhatsAppNoticeTemplate;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WhatsAppNoticeService
{
    public function __construct(
        protected WhatsAppNoticeRenderer $renderer,
    ) {}

    /**
     * @param  array<string, string|null>  $overrides
     */
    public function createDraftFromEvent(Event $event, WhatsAppNoticeTemplate $template, User $user, array $overrides = []): WhatsAppNotice
    {
        $this->assertTemplateFitsEvent($event, $template);

        return DB::transaction(function () use ($event, $template, $overrides) {
            $event->loadMissing('whatsappGroups');
            // O destino (grupos) fica só na UI — não entra no texto colado no WhatsApp.
            $body = $this->stripInternalRouting(
                $this->renderer->renderForEvent($event, $template, $overrides)
            );

            return WhatsAppNotice::query()->create([
                'event_id' => $event->id,
                'template_id' => $template->id,
                'regional_id' => $event->regional_id,
                'title' => $event->title,
                'body_final' => $body,
                'status' => WhatsAppNotice::STATUS_DRAFT,
            ]);
        });
    }

    /**
     * Grupos WhatsApp alvo do evento (roteamento manual).
     *
     * @return list<string>
     */
    public function targetGroupNames(Event $event): array
    {
        $event->loadMissing('whatsappGroups');

        return $event->whatsappGroups
            ->where('is_active', true)
            ->pluck('name')
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Remove o rodapé interno legado "[Enviar para: …]" do texto do aviso.
     * Esse destino é orientação ao operador, não parte da mensagem aos irmãos.
     */
    public function stripInternalRouting(string $body): string
    {
        $cleaned = preg_replace('/\n*\[Enviar para:[^\]]*\]\s*$/u', '', trim($body)) ?? trim($body);
        // U+FFFD = emoji/UTF-8 quebrado (ex.: URL wa.me cortada ou coluna MySQL utf8).
        $cleaned = str_replace("\u{FFFD}", '', $cleaned);
        $cleaned = preg_replace('/\n{3,}/', "\n\n", $cleaned) ?? $cleaned;

        return trim($cleaned);
    }

    public function updateDraftText(WhatsAppNotice $notice, string $bodyFinal): WhatsAppNotice
    {
        if (! $notice->isDraft()) {
            throw new InvalidArgumentException(__('Este aviso já foi enviado. Gere um rascunho novo para alterar o texto.'));
        }

        $notice->update([
            'body_final' => $this->stripInternalRouting($bodyFinal),
        ]);

        return $notice->fresh();
    }

    public function markSentManual(WhatsAppNotice $notice, User $user): WhatsAppNotice
    {
        return DB::transaction(function () use ($notice, $user) {
            $locked = WhatsAppNotice::query()->lockForUpdate()->findOrFail($notice->id);
            if (! $locked->isDraft()) {
                throw new InvalidArgumentException(__('Este aviso já foi marcado como enviado.'));
            }

            $locked->loadMissing('event.whatsappGroups');
            $snapshot = $locked->target_group_names;
            if ($snapshot === null) {
                $snapshot = $locked->event ? $this->targetGroupNames($locked->event) : [];
            }

            $locked->update([
                'status' => WhatsAppNotice::STATUS_SENT_MANUAL,
                'sent_at' => now(),
                'sent_by' => $user->id,
                'target_group_names' => $snapshot,
            ]);

            return $locked->fresh(['sender']);
        });
    }

    public function assertTemplateFitsEvent(Event $event, WhatsAppNoticeTemplate $template): void
    {
        if (! $template->is_active) {
            throw new InvalidArgumentException(__('Este modelo está inativo.'));
        }

        if ($template->regional_id !== null && (int) $template->regional_id !== (int) $event->regional_id) {
            throw new InvalidArgumentException(__('Este modelo não pertence à regional do evento.'));
        }
    }

    public function queueStartsAt(Event $event): ?CarbonInterface
    {
        $next = $event->next_open_starts_at ?? null;
        if (is_string($next) && $next !== '') {
            return Carbon::parse($next);
        }
        if ($next instanceof CarbonInterface) {
            return $next;
        }

        return $event->starts_at;
    }

    public function queueHasPassed(Event $event, ?CarbonInterface $now = null): bool
    {
        if (in_array($event->recurrence_frequency, ['weekly', 'monthly_nth', 'yearly'], true)) {
            if ($event->next_open_starts_at) {
                return false;
            }

            return $event->hasEnded($now);
        }

        return $event->hasEnded($now);
    }
}
