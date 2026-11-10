<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;
use App\Models\WhatsAppNotice;
use App\Models\WhatsAppNoticeTemplate;
use Illuminate\Support\Facades\DB;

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
        $notice->update([
            'body_final' => $this->stripInternalRouting($bodyFinal),
        ]);

        return $notice->fresh();
    }

    public function markSentManual(WhatsAppNotice $notice, User $user): WhatsAppNotice
    {
        $notice->update([
            'status' => WhatsAppNotice::STATUS_SENT_MANUAL,
            'sent_at' => now(),
            'sent_by' => $user->id,
        ]);

        return $notice->fresh();
    }
}
