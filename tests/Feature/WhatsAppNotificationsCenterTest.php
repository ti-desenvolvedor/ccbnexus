<?php

namespace Tests\Feature;

use App\Livewire\Agenda\WhatsAppNotificationsCenter;
use App\Models\Event;
use App\Models\Regional;
use App\Models\User;
use App\Models\WhatsAppNotice;
use App\Models\WhatsAppNoticeTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WhatsAppNotificationsCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_regenerating_an_open_draft_asks_for_confirmation(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);
        $regional = Regional::query()->create(['name' => 'Embu', 'slug' => 'embu-wa-center', 'is_active' => true]);
        $template = WhatsAppNoticeTemplate::query()->create([
            'name' => 'Modelo',
            'slug' => 'wa-center-confirm',
            'body' => '*{event_title}*',
            'is_active' => true,
            'is_default' => false,
        ]);
        $event = Event::query()->create([
            'regional_id' => $regional->id,
            'title' => 'Ensaio regional',
            'starts_at' => now()->addDay()->setTime(19, 30),
            'ends_at' => now()->addDay()->setTime(21, 0),
            'status' => 'published',
            'attendance_mode' => 'in_person',
            'whatsapp_enabled' => true,
            'whatsapp_notice_template_id' => $template->id,
        ]);

        $page = Livewire::actingAs($user)
            ->test(WhatsAppNotificationsCenter::class)
            ->call('openEditor', $event->id)
            ->assertDontSee('Gerar um rascunho novo?')
            ->call('generate')
            ->assertSee('Gerar um rascunho novo?')
            ->set('body_final', 'Texto editado');

        $this->assertSame(1, WhatsAppNotice::query()->where('event_id', $event->id)->count());

        $page->call('generate')->assertSet('body_final', '*Ensaio regional*');
        $this->assertSame(2, WhatsAppNotice::query()->where('event_id', $event->id)->count());
    }
}
