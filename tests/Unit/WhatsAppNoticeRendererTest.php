<?php

namespace Tests\Unit;

use App\Models\Event;
use App\Models\WhatsAppNoticeTemplate;
use App\Services\WhatsAppNoticeRenderer;
use Carbon\Carbon;
use Tests\TestCase;

class WhatsAppNoticeRendererTest extends TestCase
{
    public function test_renders_whatsapp_bold_and_emoji(): void
    {
        $memo = "\u{1F4DD}";
        $pin = "\u{1F4CD}";
        $tie = "\u{1F454}";

        $template = new WhatsAppNoticeTemplate([
            'body' => implode("\n", [
                '*Congregação Cristã no Brasil*',
                $memo.' *COMUNICADO!*',
                '*{event_title}*',
                'Próxima *{weekday}*, dia *{date}*, às *{time}*',
                $pin.' Local: *{location}*',
                $tie.' Traje: *{dress_code}*',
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
            'signature' => "*A Administração*\n*Regional Embu das Artes*",
        ]);

        $this->assertStringContainsString('*Congregação Cristã no Brasil*', $text);
        $this->assertStringContainsString($memo.' *COMUNICADO!*', $text);
        $this->assertStringContainsString('*Reunião de Oficiais*', $text);
        $this->assertStringContainsString($pin.' Local: *Administração*', $text);
        $this->assertStringContainsString($tie.' Traje: *Social*', $text);
        $this->assertStringContainsString('*A Administração*', $text);
        $this->assertSame(1, preg_match('/'.$memo.'/u', $text));
        $this->assertStringNotContainsString("\u{FFFD}", $text);
        $this->assertStringNotContainsString('[Enviar para:', $text);
        $this->assertDoesNotMatchRegularExpression('/\*[ \t]*\*/', $text);
    }
}
