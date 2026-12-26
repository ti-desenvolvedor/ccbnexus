<?php

namespace Tests\Feature;

use App\Livewire\Agenda\EventBulkEdit;
use App\Livewire\Agenda\EventForm;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\User;
use App\Models\WhatsAppGroup;
use App\Models\WhatsAppNoticeTemplate;
use App\Services\EventRecurrenceService;
use App\Services\EventService;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class EventBulkEditTest extends TestCase
{
    use RefreshDatabase;

    protected Regional $regional;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-22 10:00:00');
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CcbReferenceDataSeeder::class);
        $this->regional = Regional::query()->create(['name' => 'Regional Teste', 'slug' => 'regional-teste', 'is_active' => true]);
        session(['nexus.active_regional_id' => $this->regional->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_page_and_toolbar_button_require_the_edit_permission(): void
    {
        $viewer = $this->user(['visualizar_evento']);
        $this->actingAs($viewer)->get(route('agenda.events.bulk-edit'))->assertForbidden();
        $this->actingAs($viewer)->get(route('agenda.events.index'))->assertDontSee('Editar em lote');

        $editor = $this->user(['visualizar_evento', 'editar_evento']);
        $this->actingAs($editor)->get(route('agenda.events.index'))->assertSee('Editar em lote');
        $this->actingAs($editor)->get(route('agenda.events.bulk-edit', ['modo' => 'estrutura']))
            ->assertOk()
            ->assertSee('Editar eventos em lote')
            ->assertSee('Controlador de som');
    }

    public function test_audience_mode_applies_the_same_text_and_empty_goes_back_to_the_default(): void
    {
        $editor = $this->user(['visualizar_evento', 'editar_evento']);
        $first = $this->event('RCO Itapecerica', '2027-02-10 19:30', 'rco');
        $second = $this->event('RLM Embu', '2027-02-12 19:30', 'rlm');
        $baptism = $this->event('Batismo Centro', '2027-02-13 19:30');

        Livewire::actingAs($editor)
            ->test(EventBulkEdit::class)
            ->assertSee('RCO Itapecerica')
            ->assertDontSee('Batismo Centro')
            ->call('selectIds', [$first->id, $second->id])
            ->set('audienceText', 'Ministério e cooperadores')
            ->call('apply')
            ->assertHasNoErrors()
            ->assertSet('notice', '2 eventos alterados.');

        $this->assertSame('Ministério e cooperadores', EventService::bulletinAudience($first->fresh()));
        $this->assertSame('Ministério e cooperadores', EventService::bulletinAudience($second->fresh()));
        $this->assertSame(2, Activity::query()->where('event', 'event_bulk_edited')->count());

        Livewire::actingAs($editor)
            ->test(EventBulkEdit::class)
            ->call('selectIds', [$first->id])
            ->set('audienceText', '')
            ->call('apply')
            ->assertHasNoErrors();
        $this->assertNull(EventService::bulletinAudience($first->fresh()));

        Livewire::actingAs($editor)
            ->test(EventBulkEdit::class)
            ->call('selectIds', [$first->id])
            ->set('audienceText', '<b>Ministério</b><div>e cooperadores</div><img src=x onerror=alert(1)>')
            ->call('apply')
            ->assertHasNoErrors();
        $this->assertSame('<b>Ministério</b><div>e cooperadores</div>', EventService::bulletinAudience($first->fresh()));

        Livewire::actingAs($editor)
            ->test(EventBulkEdit::class)
            ->call('selectIds', [$baptism->id])
            ->set('audienceText', 'Todos')
            ->call('apply')
            ->assertHasErrors('selected');
        $this->assertNull(EventService::bulletinAudience($baptism->fresh()));
    }

    public function test_structure_mode_changes_only_what_was_asked_and_reaches_series_dates(): void
    {
        $editor = $this->user(['visualizar_evento', 'editar_evento']);
        $series = $this->event('Ensaio regional', '2027-01-05 19:30', 'batismo', [
            'recurrence_frequency' => 'weekly',
            'recurrence_until' => '2027-01-26',
            'needs_parking' => true,
            'needs_meals' => true,
            'meal_lunch' => true,
        ]);
        app(EventRecurrenceService::class)->syncWeeklyOccurrences($series);
        $this->assertGreaterThan(0, $series->occurrences()->count());
        $single = $this->event('Batismo Jardim', '2027-01-08 19:00');

        Livewire::actingAs($editor)
            ->test(EventBulkEdit::class)
            ->call('setMode', 'estrutura')
            ->call('selectIds', [$series->id, $single->id])
            ->call('setFlag', 'needs_av', 'yes')
            ->call('setFlag', 'needs_meals', 'no')
            ->set('expectedAttendees', '350')
            ->call('apply')
            ->assertHasNoErrors()
            ->assertSet('notice', '2 eventos alterados.')
            ->assertSet('flags.needs_av', 'keep');

        $series->refresh();
        $this->assertTrue($series->needs_av);
        $this->assertTrue($series->needs_parking);
        $this->assertFalse($series->needs_meals);
        $this->assertFalse($series->meal_lunch);
        $this->assertSame(350, $series->expected_attendees);
        foreach ($series->occurrences()->get() as $date) {
            $this->assertTrue($date->needs_av);
            $this->assertFalse($date->needs_meals);
            $this->assertSame(350, $date->expected_attendees);
        }
        $this->assertTrue($single->fresh()->needs_av);

        $log = Activity::query()->where('event', 'event_bulk_edited')->where('subject_id', $series->id)->firstOrFail();
        $this->assertTrue((bool) $log->properties['before']['needs_meals']);
        $this->assertFalse((bool) $log->properties['after']['needs_meals']);

        Livewire::actingAs($editor)
            ->test(EventBulkEdit::class)
            ->call('setMode', 'estrutura')
            ->call('selectIds', [$single->id])
            ->call('apply')
            ->assertHasErrors('changes');

        Livewire::actingAs($editor)
            ->test(EventBulkEdit::class)
            ->call('setMode', 'estrutura')
            ->call('selectIds', [$single->id])
            ->call('setFlag', 'needs_other_materials', 'yes')
            ->call('apply')
            ->assertHasErrors('changes');
        $this->assertFalse($single->fresh()->needs_other_materials);
    }

    public function test_notices_mode_needs_a_template_of_the_regional_and_replaces_groups(): void
    {
        $editor = $this->user(['visualizar_evento', 'editar_evento']);
        $event = $this->event('Batismo Jardim', '2027-01-08 19:00');
        $other = Regional::query()->create(['name' => 'Regional Vizinha', 'slug' => 'regional-vizinha', 'is_active' => true]);
        $foreignTemplate = $this->template('Modelo vizinho', $other->id);
        $template = $this->template('Modelo da regional', $this->regional->id);
        $group = WhatsAppGroup::query()->create(['regional_id' => $this->regional->id, 'name' => 'Ministério', 'slug' => 'ministerio-bulk', 'is_active' => true]);
        $foreignGroup = WhatsAppGroup::query()->create(['regional_id' => $other->id, 'name' => 'Grupo alheio', 'slug' => 'grupo-alheio-bulk', 'is_active' => true]);

        Livewire::actingAs($editor)
            ->test(EventBulkEdit::class)
            ->call('setMode', 'avisos')
            ->call('selectIds', [$event->id])
            ->call('setFlag', 'whatsapp_enabled', 'yes')
            ->call('apply')
            ->assertHasErrors('changes');

        Livewire::actingAs($editor)
            ->test(EventBulkEdit::class)
            ->call('setMode', 'avisos')
            ->call('selectIds', [$event->id])
            ->call('setFlag', 'whatsapp_enabled', 'yes')
            ->set('template', (string) $foreignTemplate->id)
            ->call('apply')
            ->assertHasErrors('changes');

        Livewire::actingAs($editor)
            ->test(EventBulkEdit::class)
            ->call('setMode', 'avisos')
            ->call('selectIds', [$event->id])
            ->set('groupsMode', 'replace')
            ->set('groupIds', [$foreignGroup->id])
            ->call('apply')
            ->assertHasErrors('changes');
        $this->assertFalse((bool) $event->fresh()->whatsapp_enabled);
        $this->assertSame(0, $event->whatsappGroups()->count());

        Livewire::actingAs($editor)
            ->test(EventBulkEdit::class)
            ->call('setMode', 'avisos')
            ->call('selectIds', [$event->id])
            ->call('setFlag', 'whatsapp_enabled', 'yes')
            ->call('setFlag', 'include_on_baptism_list', 'no')
            ->set('template', (string) $template->id)
            ->set('reportColor', 'wine')
            ->set('groupsMode', 'replace')
            ->set('groupIds', [$group->id])
            ->call('apply')
            ->assertHasNoErrors()
            ->assertSet('notice', '1 evento alterado.');

        $event->refresh();
        $this->assertTrue($event->whatsapp_enabled);
        $this->assertSame($template->id, (int) $event->whatsapp_notice_template_id);
        $this->assertFalse((bool) $event->include_on_baptism_list);
        $this->assertSame('wine', $event->report_color);
        $this->assertSame([$group->id], $event->whatsappGroups()->pluck('whatsapp_groups.id')->all());
    }

    public function test_events_of_another_regional_and_series_dates_cannot_be_edited(): void
    {
        $editor = $this->user(['visualizar_evento', 'editar_evento']);
        $other = Regional::query()->create(['name' => 'Regional Vizinha', 'slug' => 'regional-vizinha', 'is_active' => true]);
        $foreign = $this->event('Batismo vizinho', '2027-01-11 19:00', 'batismo', ['regional_id' => $other->id]);
        $series = $this->event('Culto', '2027-03-01 19:30');
        $date = $this->event('Culto', '2027-03-08 19:30', 'batismo', ['parent_event_id' => $series->id, 'is_occurrence' => true]);

        Livewire::actingAs($editor)
            ->test(EventBulkEdit::class)
            ->call('setMode', 'estrutura')
            ->set('search', 'vizinho')
            ->assertDontSee('Batismo vizinho')
            ->call('selectIds', [$foreign->id])
            ->call('setFlag', 'needs_av', 'yes')
            ->call('apply')
            ->assertForbidden();
        $this->assertFalse((bool) $foreign->fresh()->needs_av);

        Livewire::actingAs($editor)
            ->test(EventBulkEdit::class)
            ->call('setMode', 'estrutura')
            ->call('selectIds', [$date->id])
            ->call('setFlag', 'needs_av', 'yes')
            ->call('apply')
            ->assertHasErrors('selected');
        $this->assertFalse((bool) $date->fresh()->needs_av);
    }

    public function test_cancel_shows_only_on_the_data_tab_and_needs_confirmation_with_reason(): void
    {
        $admin = $this->user(['visualizar_evento', 'editar_evento', 'cancelar_evento']);
        $event = $this->event('Batismo Jardim', '2027-01-08 19:00');

        $form = Livewire::actingAs($admin)
            ->test(EventForm::class, ['event' => $event])
            ->assertSet('tab', 'main')
            ->assertSee('Cancelar evento…')
            ->assertSee('Sim, cancelar evento');

        foreach (['people', 'structure', 'local'] as $tab) {
            $form->set('tab', $tab)->assertDontSee('Cancelar evento…')->assertDontSee('Sim, cancelar evento');
        }

        $form->set('tab', 'main')
            ->call('cancelEvent')
            ->assertHasErrors('cancel_reason');
        $this->assertSame('published', $event->fresh()->status);

        $form->set('cancel_reason', 'Reunião transferida para março.')
            ->call('cancelEvent')
            ->assertHasNoErrors();
        $this->assertSame('cancelled', $event->fresh()->status);
    }

    public function test_cancel_is_refused_without_the_cancel_permission(): void
    {
        $editor = $this->user(['visualizar_evento', 'editar_evento']);
        $event = $this->event('Batismo Jardim', '2027-01-08 19:00');

        Livewire::actingAs($editor)
            ->test(EventForm::class, ['event' => $event])
            ->assertDontSee('Cancelar evento…')
            ->set('cancel_reason', 'Sem permissão')
            ->call('cancelEvent')
            ->assertForbidden();
        $this->assertSame('published', $event->fresh()->status);
    }

    /**
     * @param  list<string>  $permissions
     */
    protected function user(array $permissions): User
    {
        $user = User::factory()->create(['regional_id' => $this->regional->id]);
        $user->givePermissionTo($permissions);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function event(string $title, string $startsAt, string $type = 'batismo', array $overrides = []): Event
    {
        return Event::query()->create(array_merge([
            'regional_id' => $this->regional->id,
            'title' => $title,
            'event_type_id' => EventType::query()->where('slug', $type)->value('id'),
            'starts_at' => Carbon::parse($startsAt),
            'ends_at' => Carbon::parse($startsAt)->addHours(2),
            'status' => 'published',
            'created_by' => User::query()->value('id'),
        ], $overrides));
    }

    protected function template(string $name, ?int $regionalId): WhatsAppNoticeTemplate
    {
        return WhatsAppNoticeTemplate::query()->create([
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'body' => '*{event_title}*',
            'regional_id' => $regionalId,
            'is_active' => true,
            'is_default' => false,
        ]);
    }
}
