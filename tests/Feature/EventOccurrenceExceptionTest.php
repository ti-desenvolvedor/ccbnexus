<?php

namespace Tests\Feature;

use App\Livewire\Agenda\EventForm;
use App\Livewire\Agenda\EventQuickDrawer;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Location;
use App\Models\Regional;
use App\Models\User;
use App\Services\Agenda\EventOccurrenceService;
use App\Services\EventRecurrenceService;
use App\Services\EventService;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class EventOccurrenceExceptionTest extends TestCase
{
    use RefreshDatabase;

    private Regional $regional;

    private EventType $type;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00'));
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->regional = Regional::query()->create(['name' => 'Embu', 'slug' => 'embu', 'is_active' => true]);
        $this->type = EventType::query()->create(['name' => 'Reunião', 'slug' => 'reuniao', 'is_active' => true, 'sort_order' => 1]);
        $this->editor = $this->userWithEventPermissions($this->regional);
        session(['nexus.active_regional_id' => $this->regional->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_rescheduling_one_date_survives_editing_the_series(): void
    {
        $series = $this->firstSundaySeries();
        $december = $this->occurrenceOn($series, '2027-12-05');

        $this->service()->reschedule($december, $this->editor, [
            'starts_at' => '2027-11-28T09:00',
            'ends_at' => '2027-11-28T11:00',
            'reason' => 'Antecipado em reunião ministerial',
        ]);

        app(EventService::class)->update($series->fresh(), ['title' => 'Reunião mensal (novo nome)'], $this->editor);

        $december->refresh();
        $this->assertSame('2027-11-28 09:00', $december->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2027-12-05 09:00', $december->recurrence_original_starts_at->format('Y-m-d H:i'));
        $this->assertSame('Reunião mensal (novo nome)', $december->title);
        $this->assertTrue($december->isRescheduledOccurrence());
        $this->assertFalse($this->childExistsAt($series, '2027-12-05 09:00'));
        $this->assertSame(11, $series->occurrences()->count());
    }

    public function test_other_dates_keep_following_the_series(): void
    {
        $series = $this->firstSundaySeries();
        $december = $this->occurrenceOn($series, '2027-12-05');
        $march = $this->occurrenceOn($series, '2027-03-07');

        $this->service()->reschedule($december, $this->editor, [
            'starts_at' => '2027-11-28T09:00',
            'ends_at' => '2027-11-28T11:00',
            'reason' => 'Antecipado em reunião',
        ]);

        $this->assertSame('2027-03-07 09:00', $march->fresh()->starts_at->format('Y-m-d H:i'));
        $this->assertNull($march->fresh()->recurrence_original_starts_at);
    }

    public function test_ensure_occurrences_does_not_recreate_the_original_day(): void
    {
        $series = $this->firstSundaySeries();
        $december = $this->occurrenceOn($series, '2027-12-05');
        $this->service()->reschedule($december, $this->editor, [
            'starts_at' => '2027-11-28T09:00',
            'ends_at' => '2027-11-28T11:00',
            'reason' => 'Antecipado em reunião',
        ]);

        $created = app(EventRecurrenceService::class)->ensureOccurrences($series->fresh());

        $this->assertSame(0, $created);
        $this->assertFalse($this->childExistsAt($series, '2027-12-05 09:00'));
    }

    public function test_changing_series_time_keeps_exception_without_duplicate(): void
    {
        $series = $this->firstSundaySeries();
        $december = $this->occurrenceOn($series, '2027-12-05');
        $this->service()->reschedule($december, $this->editor, [
            'starts_at' => '2027-11-28T09:00',
            'ends_at' => '2027-11-28T11:00',
            'reason' => 'Antecipado em reunião',
        ]);

        app(EventService::class)->update($series->fresh(), [
            'starts_at' => Carbon::parse('2027-01-03 10:00'),
            'ends_at' => Carbon::parse('2027-01-03 12:00'),
        ], $this->editor);

        $this->assertSame('2027-11-28 09:00', $december->fresh()->starts_at->format('Y-m-d H:i'));
        $this->assertFalse($this->childExistsAt($series, '2027-12-05 10:00'));
        $this->assertTrue($this->childExistsAt($series, '2027-03-07 10:00'));
        $this->assertSame(11, $series->occurrences()->count());
    }

    public function test_series_location_change_reaches_regular_dates_but_not_rescheduled_one(): void
    {
        $series = $this->firstSundaySeries();
        $hall = Location::query()->create(['name' => 'Salão', 'regional_id' => $this->regional->id]);
        $house = Location::query()->create(['name' => 'Casa de oração Centro', 'regional_id' => $this->regional->id]);
        $december = $this->occurrenceOn($series, '2027-12-05');
        $this->service()->reschedule($december, $this->editor, [
            'starts_at' => '2027-11-28T09:00',
            'ends_at' => '2027-11-28T11:00',
            'location_id' => $house->id,
            'reason' => 'Antecipado em reunião',
        ]);

        app(EventService::class)->update($series->fresh(), ['location_id' => $hall->id], $this->editor);

        $this->assertSame($hall->id, $this->occurrenceOn($series, '2027-03-07')->location_id);
        $this->assertSame($house->id, $december->fresh()->location_id);
    }

    public function test_cancelling_one_date_keeps_the_rest_and_survives_series_save(): void
    {
        $series = $this->firstSundaySeries();
        $december = $this->occurrenceOn($series, '2027-12-05');

        $this->service()->cancel($december, $this->editor, 'Sem reunião em dezembro');
        app(EventService::class)->update($series->fresh(), ['title' => 'Outro título'], $this->editor);

        $december->refresh();
        $this->assertSame('cancelled', $december->status);
        $this->assertSame('Sem reunião em dezembro', $december->cancellation_reason);
        $this->assertSame(1, $series->occurrences()->where('status', 'cancelled')->count());
        $this->assertSame(11, $series->occurrences()->count());
    }

    public function test_restore_brings_the_date_back_to_the_series(): void
    {
        $series = $this->firstSundaySeries();
        $december = $this->occurrenceOn($series, '2027-12-05');
        $this->service()->cancel($december, $this->editor, 'Sem reunião em dezembro');

        $this->service()->restore($december->fresh(), $this->editor, 'Reunião mantida afinal');

        $december->refresh();
        $this->assertSame('2027-12-05 09:00', $december->starts_at->format('Y-m-d H:i'));
        $this->assertSame($series->status, $december->status);
        $this->assertNull($december->recurrence_original_starts_at);
        $this->assertNull($december->cancelled_at);
    }

    public function test_reason_is_required(): void
    {
        $december = $this->occurrenceOn($this->firstSundaySeries(), '2027-12-05');

        $this->expectException(ValidationException::class);

        $this->service()->reschedule($december, $this->editor, [
            'starts_at' => '2027-11-28T09:00',
            'ends_at' => '2027-11-28T11:00',
            'reason' => '',
        ]);
    }

    public function test_past_date_cannot_be_changed(): void
    {
        $december = $this->occurrenceOn($this->firstSundaySeries(), '2027-12-05');
        Carbon::setTestNow(Carbon::parse('2027-12-10 10:00'));

        $this->expectException(ValidationException::class);

        $this->service()->cancel($december, $this->editor, 'Tarde demais');
    }

    public function test_user_from_other_regional_cannot_change_a_date(): void
    {
        $december = $this->occurrenceOn($this->firstSundaySeries(), '2027-12-05');
        $other = Regional::query()->create(['name' => 'Itapecerica', 'slug' => 'itapecerica', 'is_active' => true]);
        $intruder = $this->userWithEventPermissions($other);

        try {
            $this->service()->reschedule($december, $intruder, [
                'starts_at' => '2027-11-28T09:00',
                'ends_at' => '2027-11-28T11:00',
                'reason' => 'Tentativa fora do escopo',
            ]);
            $this->fail('Deveria negar remarcação fora da regional.');
        } catch (AuthorizationException) {
        }

        try {
            $this->service()->cancel($december, $intruder, 'Tentativa fora do escopo');
            $this->fail('Deveria negar cancelamento fora da regional.');
        } catch (AuthorizationException) {
        }

        $this->assertSame('2027-12-05 09:00', $december->fresh()->starts_at->format('Y-m-d H:i'));
        $this->assertNotSame('cancelled', $december->fresh()->status);
    }

    public function test_location_from_other_regional_is_rejected(): void
    {
        $december = $this->occurrenceOn($this->firstSundaySeries(), '2027-12-05');
        $other = Regional::query()->create(['name' => 'Itapecerica', 'slug' => 'itapecerica', 'is_active' => true]);
        $foreign = Location::query()->create(['name' => 'Local de fora', 'regional_id' => $other->id]);

        $this->expectException(ValidationException::class);

        $this->service()->reschedule($december, $this->editor, [
            'starts_at' => '2027-11-28T09:00',
            'ends_at' => '2027-11-28T11:00',
            'location_id' => $foreign->id,
            'reason' => 'Local trocado',
        ]);
    }

    public function test_reschedule_is_audited_with_reason(): void
    {
        $december = $this->occurrenceOn($this->firstSundaySeries(), '2027-12-05');

        $this->service()->reschedule($december, $this->editor, [
            'starts_at' => '2027-11-28T09:00',
            'ends_at' => '2027-11-28T11:00',
            'reason' => 'Antecipado em reunião',
        ]);

        $log = Activity::query()->where('event', 'occurrence_rescheduled')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame($this->editor->id, $log->causer_id);
        $this->assertSame('Antecipado em reunião', $log->properties['reason']);
        $this->assertSame($december->parent_event_id, $log->properties['series_id']);
    }

    public function test_drawer_opens_occurrence_and_reschedules_only_that_date(): void
    {
        $series = $this->firstSundaySeries();
        $december = $this->occurrenceOn($series, '2027-12-05');
        $this->actingAs($this->editor);

        Livewire::test(EventQuickDrawer::class)
            ->dispatch('agenda-quick-edit', eventId: $december->id)
            ->assertSet('open', true)
            ->assertSet('mode', 'occurrence')
            ->assertSet('seriesId', $series->id)
            ->set('starts_at', '2027-11-28T09:00')
            ->set('ends_at', '2027-11-28T11:00')
            ->call('save')
            ->assertHasErrors('reason')
            ->set('reason', 'Antecipado em reunião')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('open', false);

        $this->assertSame('2027-11-28 09:00', $december->fresh()->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2027-01-03 09:00', $series->fresh()->starts_at->format('Y-m-d H:i'));
    }

    public function test_drawer_cancels_only_that_date(): void
    {
        $series = $this->firstSundaySeries();
        $december = $this->occurrenceOn($series, '2027-12-05');
        $this->actingAs($this->editor);

        Livewire::test(EventQuickDrawer::class)
            ->dispatch('agenda-quick-edit', eventId: $december->id)
            ->set('reason', 'Sem reunião em dezembro')
            ->call('cancelOccurrence')
            ->assertHasNoErrors();

        $this->assertSame('cancelled', $december->fresh()->status);
        $this->assertSame(1, $series->occurrences()->where('status', 'cancelled')->count());
    }

    public function test_drawer_forbids_occurrence_of_other_regional(): void
    {
        $december = $this->occurrenceOn($this->firstSundaySeries(), '2027-12-05');
        $other = Regional::query()->create(['name' => 'Itapecerica', 'slug' => 'itapecerica', 'is_active' => true]);
        $intruder = $this->userWithEventPermissions($other);
        session(['nexus.active_regional_id' => $other->id]);
        $this->actingAs($intruder);

        Livewire::test(EventQuickDrawer::class)
            ->dispatch('agenda-quick-edit', eventId: $december->id)
            ->assertForbidden();
    }

    public function test_series_form_lists_and_restores_changed_dates(): void
    {
        $series = $this->firstSundaySeries();
        $december = $this->occurrenceOn($series, '2027-12-05');
        $this->service()->cancel($december, $this->editor, 'Sem reunião em dezembro');
        $this->actingAs($this->editor);

        Livewire::test(EventForm::class, ['event' => $series->fresh()])
            ->set('tab', 'recurrence')
            ->assertSee('Datas alteradas nesta série')
            ->assertSee('Sem reunião em dezembro')
            ->call('startRestoreOccurrence', $december->id)
            ->call('restoreOccurrence')
            ->assertHasErrors('occurrenceRestoreReason')
            ->set('occurrenceRestoreReason', 'Reunião mantida afinal')
            ->call('restoreOccurrence')
            ->assertHasNoErrors();

        $this->assertNull($december->fresh()->recurrence_original_starts_at);
        $this->assertNotSame('cancelled', $december->fresh()->status);
    }

    public function test_series_form_lists_upcoming_dates_with_single_date_action(): void
    {
        $series = $this->firstSundaySeries();
        $december = $this->occurrenceOn($series, '2027-12-05');
        $this->service()->reschedule($december, $this->editor, [
            'starts_at' => '2027-11-28T09:00',
            'ends_at' => '2027-11-28T11:00',
            'reason' => 'Antecipado em reunião',
        ]);
        $this->actingAs($this->editor);

        Livewire::test(EventForm::class, ['event' => $series->fresh()])
            ->set('tab', 'recurrence')
            ->assertSee('Próximas datas da série')
            ->assertSee('Alterar só esta data')
            ->assertSee('Remarcada (era 05/12)')
            ->assertSeeHtml("eventId: {$december->id}");
    }

    public function test_series_form_is_forbidden_without_edit_permission(): void
    {
        $series = $this->firstSundaySeries();
        $viewer = User::factory()->create(['regional_id' => $this->regional->id, 'is_super_admin' => false]);
        $viewer->givePermissionTo(['visualizar_evento']);
        $this->actingAs($viewer);

        Livewire::test(EventForm::class, ['event' => $series->fresh()])
            ->assertForbidden();
    }

    public function test_occurrence_edit_url_opens_series_on_that_date(): void
    {
        $series = $this->firstSundaySeries();
        $december = $this->occurrenceOn($series, '2027-12-05');
        $this->actingAs($this->editor);

        Livewire::test(EventForm::class, ['event' => $december])
            ->assertRedirect(route('agenda.events.edit', ['event' => $series->id, 'data' => $december->id]));

        Livewire::withQueryParams(['data' => $december->id])
            ->test(EventForm::class, ['event' => $series->fresh()])
            ->assertSet('tab', 'recurrence')
            ->assertSet('highlightOccurrenceId', $december->id);
    }

    public function test_editor_page_includes_the_date_drawer(): void
    {
        $series = $this->firstSundaySeries();
        $this->actingAs($this->editor);

        $this->get(route('agenda.events.edit', $series))
            ->assertOk()
            ->assertSeeLivewire(EventQuickDrawer::class);
    }

    private function service(): EventOccurrenceService
    {
        return app(EventOccurrenceService::class);
    }

    private function userWithEventPermissions(Regional $regional): User
    {
        $user = User::factory()->create(['regional_id' => $regional->id]);
        $user->givePermissionTo(['visualizar_evento', 'criar_evento', 'editar_evento', 'cancelar_evento']);

        return $user;
    }

    private function firstSundaySeries(): Event
    {
        return app(EventService::class)->store([
            'regional_id' => $this->regional->id,
            'title' => 'Reunião mensal',
            'event_type_id' => $this->type->id,
            'starts_at' => Carbon::parse('2027-01-03 09:00'),
            'ends_at' => Carbon::parse('2027-01-03 11:00'),
            'status' => 'draft',
            'is_occurrence' => false,
            'recurrence_frequency' => 'monthly_nth',
            'recurrence_until' => '2027-12-31',
            'recurrence_interval_weeks' => 1,
            'recurrence_config' => ['nth' => 1, 'weekday' => 0, 'months' => ['type' => 'all', 'list' => []]],
        ], $this->editor);
    }

    private function occurrenceOn(Event $series, string $date): Event
    {
        $occurrence = $series->occurrences()->whereDate('starts_at', $date)->first();
        $this->assertNotNull($occurrence, "Sem ocorrência em {$date}");

        return $occurrence;
    }

    private function childExistsAt(Event $series, string $startsAt): bool
    {
        return $series->occurrences()->where('starts_at', Carbon::parse($startsAt))->exists();
    }
}
