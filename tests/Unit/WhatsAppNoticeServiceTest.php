<?php

namespace Tests\Unit;

use App\Models\Event;
use App\Models\Regional;
use App\Models\User;
use App\Models\WhatsAppGroup;
use App\Models\WhatsAppNotice;
use App\Models\WhatsAppNoticeTemplate;
use App\Services\WhatsAppNoticeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppNoticeServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_does_not_include_routing_footer_in_body(): void
    {
        $user = User::factory()->create();
        $regional = Regional::query()->create([
            'name' => 'Embu',
            'slug' => 'embu-wa',
            'is_active' => true,
        ]);

        $event = Event::query()->create([
            'regional_id' => $regional->id,
            'title' => 'RMA - ITS - Jd. Marilu',
            'starts_at' => now()->addDay()->setTime(19, 30),
            'ends_at' => now()->addDay()->setTime(21, 0),
            'status' => 'published',
            'attendance_mode' => 'in_person',
            'whatsapp_enabled' => true,
        ]);

        $group = WhatsAppGroup::query()->create([
            'regional_id' => $regional->id,
            'name' => 'Ministério',
            'slug' => 'ministerio-test',
            'is_active' => true,
        ]);
        $event->whatsappGroups()->attach($group->id);

        $template = WhatsAppNoticeTemplate::query()->create([
            'name' => 'Teste',
            'slug' => 'wa-test-no-footer',
            'body' => "\u{1F4DD} *COMUNICADO!*\n\n*{event_title}*\n\u{1F4CD} Local: *{location}*",
            'is_active' => true,
            'is_default' => false,
        ]);

        $notice = app(WhatsAppNoticeService::class)->createDraftFromEvent($event, $template, $user, [
            'location' => 'Jardim Marilu',
            'signature' => "*A Administração*\n*Regional Embu das Artes*",
        ]);

        $this->assertStringContainsString("\u{1F4DD} *COMUNICADO!*", $notice->body_final);
        $this->assertStringContainsString("\u{1F4CD} Local: *Jardim Marilu*", $notice->body_final);
        $this->assertStringContainsString('*RMA - ITS - Jd. Marilu*', $notice->body_final);
        $this->assertStringNotContainsString("\u{FFFD}", $notice->body_final);
        $this->assertStringNotContainsString('[Enviar para:', $notice->body_final);
        $this->assertStringNotContainsString('Ministério', $notice->body_final);
        $this->assertSame(['Ministério'], app(WhatsAppNoticeService::class)->targetGroupNames($event));
    }

    public function test_strip_internal_routing_removes_legacy_footer(): void
    {
        $service = app(WhatsAppNoticeService::class);
        $body = "*COMUNICADO!*\n\nTexto\n\n[Enviar para: Ministério]";

        $this->assertSame("*COMUNICADO!*\n\nTexto", $service->stripInternalRouting($body));
    }

    public function test_strip_removes_replacement_characters_from_broken_emoji(): void
    {
        $service = app(WhatsAppNoticeService::class);
        $body = "A Paz\n\u{FFFD} *COMUNICADO!*\n\u{FFFD} *Local:* X";

        $this->assertSame("A Paz\n *COMUNICADO!*\n *Local:* X", $service->stripInternalRouting($body));
    }

    public function test_update_draft_strips_routing_footer(): void
    {
        $template = WhatsAppNoticeTemplate::query()->create([
            'name' => 'T',
            'slug' => 'wa-t-update',
            'body' => '*COMUNICADO!*',
            'is_active' => true,
            'is_default' => false,
        ]);

        $event = Event::query()->create([
            'title' => 'X',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'status' => 'published',
            'attendance_mode' => 'in_person',
            'whatsapp_enabled' => true,
        ]);

        $notice = WhatsAppNotice::query()->create([
            'event_id' => $event->id,
            'template_id' => $template->id,
            'title' => 'X',
            'body_final' => 'Antigo',
            'status' => WhatsAppNotice::STATUS_DRAFT,
        ]);

        $updated = app(WhatsAppNoticeService::class)->updateDraftText(
            $notice,
            "*COMUNICADO!*\n\nOk\n\n[Enviar para: Ministério, Música]"
        );

        $this->assertSame("*COMUNICADO!*\n\nOk", $updated->body_final);
    }

    public function test_cannot_update_or_remark_a_sent_notice(): void
    {
        $user = User::factory()->create();
        $template = WhatsAppNoticeTemplate::query()->create([
            'name' => 'T',
            'slug' => 'wa-t-sent-lock',
            'body' => '*COMUNICADO!*',
            'is_active' => true,
            'is_default' => false,
        ]);
        $event = Event::query()->create([
            'title' => 'X',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'status' => 'published',
            'attendance_mode' => 'in_person',
            'whatsapp_enabled' => true,
        ]);
        $notice = WhatsAppNotice::query()->create([
            'event_id' => $event->id,
            'template_id' => $template->id,
            'title' => 'X',
            'body_final' => 'Texto',
            'status' => WhatsAppNotice::STATUS_DRAFT,
        ]);

        $service = app(WhatsAppNoticeService::class);
        $sent = $service->markSentManual($notice, $user);
        $sentAt = $sent->sent_at?->toDateTimeString();

        try {
            $service->updateDraftText($sent, 'Novo texto');
            $this->fail('Rascunho enviado não deve ser editado.');
        } catch (\InvalidArgumentException $e) {
            $this->assertSame('Texto', $sent->fresh()->body_final);
        }

        try {
            $service->markSentManual($sent->fresh(), $user);
            $this->fail('Remarcar não deve sobrescrever o envio.');
        } catch (\InvalidArgumentException $e) {
            $this->assertSame($sentAt, $sent->fresh()->sent_at?->toDateTimeString());
            $this->assertSame($user->id, $sent->fresh()->sent_by);
        }
    }

    public function test_create_draft_rejects_template_from_another_regional(): void
    {
        $home = Regional::query()->create(['name' => 'Casa', 'slug' => 'casa-wa-svc', 'is_active' => true]);
        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-wa-svc', 'is_active' => true]);
        $user = User::factory()->create();
        $event = Event::query()->create([
            'regional_id' => $home->id,
            'title' => 'Local',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'status' => 'published',
            'attendance_mode' => 'in_person',
            'whatsapp_enabled' => true,
        ]);
        $template = WhatsAppNoticeTemplate::query()->create([
            'regional_id' => $other->id,
            'name' => 'Alheio',
            'slug' => 'wa-foreign-svc',
            'body' => '*x*',
            'is_active' => true,
            'is_default' => false,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        app(WhatsAppNoticeService::class)->createDraftFromEvent($event, $template, $user);
    }
}
