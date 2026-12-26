<?php

namespace Tests\Feature;

use App\Livewire\Agenda\WhatsAppNotificationsCenter;
use App\Models\Event;
use App\Models\Regional;
use App\Models\User;
use App\Models\WhatsAppGroup;
use App\Models\WhatsAppNotice;
use App\Models\WhatsAppNoticeTemplate;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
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

    public function test_list_hides_past_by_default_and_can_include_it(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 12:00:00', config('app.timezone')));
        [$user, $regional] = $this->superOnRegional('embu-wa-list');
        $this->event($regional, 'Culto antigo', [
            'starts_at' => '2026-12-20 19:00:00',
            'ends_at' => '2026-12-20 21:00:00',
        ]);
        $this->event($regional, 'Culto futuro', [
            'starts_at' => '2026-12-28 19:00:00',
            'ends_at' => '2026-12-28 21:00:00',
        ]);

        Livewire::actingAs($user)
            ->test(WhatsAppNotificationsCenter::class)
            ->assertSee('Culto futuro')
            ->assertDontSee('Culto antigo')
            ->assertSee('Ocultar o que já passou')
            ->set('hidePast', false)
            ->assertSee('Culto antigo')
            ->assertSee('Já passou');
    }

    public function test_open_series_with_past_start_remains_on_the_queue(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 12:00:00', config('app.timezone')));
        [$user, $regional] = $this->superOnRegional('embu-wa-series');
        $series = $this->event($regional, 'Ensaio da serie', [
            'starts_at' => '2026-01-05 19:00:00',
            'ends_at' => '2026-01-05 21:00:00',
            'recurrence_frequency' => 'weekly',
        ]);
        Event::query()->create([
            'regional_id' => $regional->id,
            'parent_event_id' => $series->id,
            'is_occurrence' => true,
            'title' => 'Ensaio da serie',
            'starts_at' => '2026-12-28 19:00:00',
            'ends_at' => '2026-12-28 21:00:00',
            'status' => 'published',
            'attendance_mode' => 'in_person',
            'whatsapp_enabled' => true,
        ]);

        Livewire::actingAs($user)
            ->test(WhatsAppNotificationsCenter::class)
            ->assertSee('Ensaio da serie')
            ->assertSee('28/12/2026')
            ->assertDontSee('Já passou');
    }

    public function test_sent_filter_hides_pending_events(): void
    {
        [$user, $regional] = $this->superOnRegional('embu-wa-sent');
        $template = $this->template('wa-sent-filter');
        $pending = $this->event($regional, 'Ainda pendente');
        $sent = $this->event($regional, 'Ja foi enviado');
        WhatsAppNotice::query()->create([
            'event_id' => $sent->id,
            'template_id' => $template->id,
            'regional_id' => $regional->id,
            'title' => $sent->title,
            'body_final' => 'Texto enviado',
            'status' => WhatsAppNotice::STATUS_SENT_MANUAL,
            'sent_at' => now(),
            'sent_by' => $user->id,
        ]);

        Livewire::actingAs($user)
            ->test(WhatsAppNotificationsCenter::class)
            ->assertSee('Ainda pendente')
            ->assertSee('Ja foi enviado')
            ->set('sendFilter', 'sent')
            ->assertSee('Ja foi enviado')
            ->assertDontSee('Ainda pendente')
            ->set('sendFilter', 'pending')
            ->assertSee('Ainda pendente')
            ->assertDontSee('Ja foi enviado');
    }

    public function test_mark_sent_records_sender_and_does_not_overwrite_trail(): void
    {
        [$user, $regional] = $this->superOnRegional('embu-wa-mark');
        $user->forceFill(['name' => 'Secretaria Embu'])->save();
        $template = $this->template('wa-mark-sent');
        $event = $this->event($regional, 'RMA Jardim', [
            'whatsapp_notice_template_id' => $template->id,
        ]);
        $group = WhatsAppGroup::query()->create([
            'regional_id' => $regional->id,
            'name' => 'Musica',
            'slug' => 'musica-wa-mark',
            'is_active' => true,
        ]);
        $event->whatsappGroups()->attach($group->id);

        $page = Livewire::actingAs($user)
            ->test(WhatsAppNotificationsCenter::class)
            ->call('openEditor', $event->id)
            ->call('generate')
            ->call('markSent')
            ->assertSee('Enviado');

        $notice = WhatsAppNotice::query()->where('event_id', $event->id)->firstOrFail();
        $sentAt = $notice->sent_at?->toDateTimeString();
        $this->assertSame(WhatsAppNotice::STATUS_SENT_MANUAL, $notice->status);
        $this->assertSame($user->id, $notice->sent_by);
        $this->assertSame(['Musica'], $notice->target_group_names);

        $page->call('markSent');
        $notice->refresh();
        $this->assertSame($sentAt, $notice->sent_at?->toDateTimeString());
        $this->assertSame($user->id, $notice->sent_by);

        $page->call('generate');
        $this->assertSame(2, WhatsAppNotice::query()->where('event_id', $event->id)->count());
        $this->assertSame(WhatsAppNotice::STATUS_SENT_MANUAL, $notice->fresh()->status);
    }

    public function test_viewer_cannot_save_draft(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $regional = Regional::query()->create(['name' => 'Embu', 'slug' => 'embu-wa-viewer', 'is_active' => true]);
        session(['nexus.active_regional_id' => $regional->id]);
        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo(['visualizar_evento']);
        $editor = User::factory()->create(['regional_id' => $regional->id, 'is_super_admin' => true]);
        $template = $this->template('wa-viewer');
        $event = $this->event($regional, 'Evento do visualizador', [
            'whatsapp_notice_template_id' => $template->id,
        ]);

        Livewire::actingAs($editor)
            ->test(WhatsAppNotificationsCenter::class)
            ->call('openEditor', $event->id)
            ->call('generate');

        $notice = WhatsAppNotice::query()->where('event_id', $event->id)->firstOrFail();
        $this->assertFalse($viewer->can('update', $notice));

        Livewire::actingAs($viewer)
            ->test(WhatsAppNotificationsCenter::class)
            ->assertSee('Evento do visualizador')
            ->assertSee('Só leitura')
            ->call('openEditor', $event->id)
            ->assertForbidden();

        $this->actingAs($viewer);
        $this->assertFalse($viewer->can('update', $notice));
        $this->assertSame($notice->body_final, $notice->fresh()->body_final);
    }

    public function test_other_regional_cannot_see_or_mark_notice(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $home = Regional::query()->create(['name' => 'Casa', 'slug' => 'casa-wa-leak', 'is_active' => true]);
        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-wa-leak', 'is_active' => true]);
        session(['nexus.active_regional_id' => $home->id]);

        $editor = User::factory()->create(['regional_id' => $home->id]);
        $editor->givePermissionTo(['visualizar_evento', 'editar_evento', 'gerenciar_avisos']);
        $template = $this->template('wa-leak');
        $foreign = $this->event($other, 'Evento alheio', [
            'whatsapp_notice_template_id' => $template->id,
        ]);

        $notice = WhatsAppNotice::query()->create([
            'event_id' => $foreign->id,
            'template_id' => $template->id,
            'regional_id' => $other->id,
            'title' => $foreign->title,
            'body_final' => 'Texto alheio',
            'status' => WhatsAppNotice::STATUS_DRAFT,
        ]);

        Livewire::actingAs($editor)
            ->test(WhatsAppNotificationsCenter::class)
            ->assertDontSee('Evento alheio')
            ->call('openEditor', $foreign->id)
            ->assertForbidden();

        $this->assertFalse($editor->can('markSent', $notice));
        $this->assertFalse($editor->can('view', $notice));
        $this->actingAs($editor)->get(route('agenda.whatsapp.index'))->assertOk();
        $this->assertSame(WhatsAppNotice::STATUS_DRAFT, $notice->fresh()->status);
    }

    public function test_guest_without_permission_cannot_open_the_queue(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $regional = Regional::query()->create(['name' => 'Embu', 'slug' => 'embu-wa-route', 'is_active' => true]);
        $user = User::factory()->create(['regional_id' => $regional->id]);

        $this->actingAs($user)->get(route('agenda.whatsapp.index'))->assertForbidden();
    }

    public function test_generate_rejects_template_from_another_regional(): void
    {
        [$user, $regional] = $this->superOnRegional('embu-wa-tpl');
        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-wa-tpl', 'is_active' => true]);
        $foreignTemplate = WhatsAppNoticeTemplate::query()->create([
            'regional_id' => $other->id,
            'name' => 'Modelo alheio',
            'slug' => 'wa-foreign-tpl',
            'body' => '*alheio*',
            'is_active' => true,
            'is_default' => false,
        ]);
        $event = $this->event($regional, 'Evento local', [
            'whatsapp_notice_template_id' => $foreignTemplate->id,
        ]);

        Livewire::actingAs($user)
            ->test(WhatsAppNotificationsCenter::class)
            ->call('openEditor', $event->id)
            ->set('selected_template_id', $foreignTemplate->id)
            ->call('generate')
            ->assertHasErrors(['selected_template_id']);

        $this->assertSame(0, WhatsAppNotice::query()->where('event_id', $event->id)->count());
    }

    /**
     * @return array{0: User, 1: Regional}
     */
    protected function superOnRegional(string $slug): array
    {
        $regional = Regional::query()->create(['name' => 'Embu', 'slug' => $slug, 'is_active' => true]);
        $user = User::factory()->create(['is_super_admin' => true]);
        session(['nexus.active_regional_id' => $regional->id]);

        return [$user, $regional];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function event(Regional $regional, string $title, array $overrides = []): Event
    {
        return Event::query()->create(array_merge([
            'regional_id' => $regional->id,
            'title' => $title,
            'starts_at' => now()->addDay()->setTime(19, 30),
            'ends_at' => now()->addDay()->setTime(21, 0),
            'status' => 'published',
            'attendance_mode' => 'in_person',
            'whatsapp_enabled' => true,
        ], $overrides));
    }

    protected function template(string $slug): WhatsAppNoticeTemplate
    {
        return WhatsAppNoticeTemplate::query()->create([
            'name' => 'Modelo',
            'slug' => $slug,
            'body' => '*{event_title}*',
            'is_active' => true,
            'is_default' => false,
        ]);
    }
}
