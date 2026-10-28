<?php

namespace Tests\Unit;

use App\Models\Event;
use App\Models\WhatsAppNoticeTemplate;
use App\Services\WhatsAppNoticeRenderer;
use Carbon\Carbon;
use Tests\TestCase;

class WhatsAppNoticeRendererTest extends TestCase
{
    public function test_renders_whatsapp_bold_and_strips_empty_markers(): void
    {
        $template = new WhatsAppNoticeTemplate([
            'body' => implode("\n", [
                '*Congregação Cristã no Brasil*',
                '📝 *COMUNICADO!*',
                '*{event_title}*',
                'Próxima *{weekday}*, dia *{date}*, às *{time}*',
                '📍 Local: *{location}*',
                '👔 Traje: *{dress_code}*',
                '{notes}',
                '{signature}',
            ]),
        ]);

        $event = new Event([
            'title' => 'Reunião de Oficiais',
            'dress_code' => 'social',
        ]);
        $event->starts_at = Carbon::parse('2026-11-03 19:30:00');
        $event->setRelation('location', null);
        $event->setRelation('eventType', null);
        $event->setRelation('publicPositions', collect());
        $event->setRelation('whatsappGroups', collect());

        $text = app(WhatsAppNoticeRenderer::class)->renderForEvent($event, $template, [
            'location' => 'Administração',
            'notes' => '',
            'signature' => '',
        ]);

        $this->assertStringContainsString('*Congregação Cristã no Brasil*', $text);
        $this->assertStringContainsString('📝 *COMUNICADO!*', $text);
        $this->assertStringContainsString('*Reunião de Oficiais*', $text);
        $this->assertStringContainsString('📍 Local: *Administração*', $text);
        $this->assertStringContainsString('👔 Traje: *Social*', $text);
        $this->assertStringNotContainsString('ℭ', $text);
        $this->assertDoesNotMatchRegularExpression('/\*[ \t]*\*/', $text);
    }
}
