<?php

namespace Tests\Feature;

use App\Livewire\Agenda\EventForm;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\User;
use App\Services\EventService;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\CreatesRbacPersonas;
use Tests\TestCase;

class EventSeriesStartAlignTest extends TestCase
{
    use CreatesRbacPersonas;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-26 12:00:00'));
        $this->seedRbacPermissions();
        $this->seed(CcbReferenceDataSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_new_event_moves_the_open_start_when_monthly_recurrence_changes(): void
    {
        [$user, $regional] = $this->editor();

        Livewire::actingAs($user)
            ->test(EventForm::class)
            ->set('regional_id', $regional->id)
            ->set('title', 'Ensaio mensal')
            ->set('starts_at', '2026-12-27T09:00')
            ->set('ends_at', '2026-12-27T11:00')
            ->set('recurrence_frequency', 'monthly_nth')
            ->assertSet('starts_at', '2027-01-08T09:00')
            ->assertSet('ends_at', '2027-01-08T11:00')
            ->set('recurrence_until', '2027-06-30')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $series = Event::query()->where('title', 'Ensaio mensal')->where('is_occurrence', false)->first();
        $this->assertNotNull($series);
        $this->assertSame('2027-01-08 09:00:00', $series->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2027-01-08 11:00:00', $series->ends_at->format('Y-m-d H:i:s'));

        $this->actingAs($user)
            ->get(route('agenda.events.edit', $series))
            ->assertOk()
            ->assertSee('Editar evento');
    }

    public function test_editing_an_open_series_keeps_the_same_event_and_moves_its_date(): void
    {
        [$user, $regional] = $this->editor();
        $series = $this->openSundaySeries($regional, $user);
        $seriesId = $series->id;

        Livewire::actingAs($user)
            ->test(EventForm::class, ['event' => $series])
            ->set('recurrence_monthly_weekday', 6)
            ->assertSet('starts_at', '2027-09-25T09:00')
            ->assertSet('ends_at', '2027-09-25T11:00')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $series->refresh();
        $this->assertSame($seriesId, $series->id);
        $this->assertSame('2027-09-25 09:00:00', $series->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame(6, (int) ($series->recurrence_config['weekday'] ?? -1));

        $this->actingAs($user)
            ->get(route('agenda.events.edit', $series))
            ->assertOk()
            ->assertSee('Editar evento')
            ->assertSee('2027-09-25T09:00', false);
    }

    public function test_passed_series_date_is_not_rewritten_when_the_rule_changes(): void
    {
        [$user, $regional] = $this->editor();
        $series = app(EventService::class)->store([
            'regional_id' => $regional->id,
            'title' => 'Batismo do primeiro sábado',
            'event_type_id' => EventType::query()->where('slug', 'reuniao')->value('id'),
            'starts_at' => Carbon::parse('2026-01-03 18:30:00'),
            'ends_at' => Carbon::parse('2026-01-03 20:30:00'),
            'status' => 'published',
            'recurrence_frequency' => 'monthly_nth',
            'recurrence_until' => '2027-06-30',
            'recurrence_config' => [
                'nth' => 1,
                'weekday' => 6,
                'months' => ['type' => 'all', 'list' => []],
            ],
        ], $user);

        Livewire::actingAs($user)
            ->test(EventForm::class, ['event' => $series->fresh()])
            ->set('recurrence_monthly_nth', 2)
            ->assertSet('starts_at', '2026-01-03T18:30')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $series->refresh();
        $this->assertSame('2026-01-03 18:30:00', $series->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame(2, (int) ($series->recurrence_config['nth'] ?? 0));

        $this->actingAs($user)
            ->get(route('agenda.events.edit', $series))
            ->assertOk()
            ->assertSee('Editar evento');
    }

    public function test_changing_the_open_start_moves_the_end_by_the_same_period(): void
    {
        [$user, $regional] = $this->editor();

        Livewire::actingAs($user)
            ->test(EventForm::class)
            ->set('regional_id', $regional->id)
            ->set('title', 'Culto com período')
            ->set('starts_at', '2026-12-27T09:00')
            ->set('ends_at', '2026-12-27T11:30')
            ->set('starts_at', '2026-12-29T09:00')
            ->assertSet('starts_at', '2026-12-29T09:00')
            ->assertSet('ends_at', '2026-12-29T11:30')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $created = Event::query()->where('title', 'Culto com período')->first();
        $this->assertNotNull($created);
        $this->assertSame('2026-12-29 09:00:00', $created->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-29 11:30:00', $created->ends_at->format('Y-m-d H:i:s'));

        $series = $this->openSundaySeries($regional, $user);
        $seriesId = $series->id;

        Livewire::actingAs($user)
            ->test(EventForm::class, ['event' => $series])
            ->set('starts_at', '2027-09-26T22:00')
            ->set('ends_at', '2027-09-27T01:00')
            ->set('starts_at', '2027-09-26T20:00')
            ->assertSet('starts_at', '2027-09-26T20:00')
            ->assertSet('ends_at', '2027-09-26T23:00')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $series->refresh();
        $this->assertSame($seriesId, $series->id);
        $this->assertSame('2027-09-26 20:00:00', $series->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2027-09-26 23:00:00', $series->ends_at->format('Y-m-d H:i:s'));

        $this->actingAs($user)
            ->get(route('agenda.events.edit', $series))
            ->assertOk()
            ->assertSee('Editar evento');
    }

    public function test_changing_start_and_stale_end_together_still_keeps_the_period(): void
    {
        [$user] = $this->editor();

        Livewire::actingAs($user)
            ->test(EventForm::class)
            ->set('starts_at', '2026-12-27T09:00')
            ->set('ends_at', '2026-12-27T11:00')
            ->set([
                'starts_at' => '2026-12-30T09:00',
                'ends_at' => '2026-12-27T11:00',
            ])
            ->assertSet('starts_at', '2026-12-30T09:00')
            ->assertSet('ends_at', '2026-12-30T11:00');
    }

    public function test_viewer_from_another_regional_cannot_edit_the_aligned_series(): void
    {
        $graph = $this->makeRbacPersonaGraph(withEvents: false);
        $series = $this->openSundaySeries($graph->embu, $graph->administradorRegional);

        Livewire::actingAs($graph->administradorRegional)
            ->test(EventForm::class, ['event' => $series])
            ->set('recurrence_monthly_weekday', 6)
            ->call('saveDraft')
            ->assertHasNoErrors();

        $this->actingAs($graph->visualizadorOutra)
            ->get(route('agenda.events.edit', $series->fresh()))
            ->assertForbidden();

        $this->actingAs($graph->visualizadorEmbu)
            ->get(route('agenda.events.edit', $series->fresh()))
            ->assertForbidden();
    }

    /**
     * @return array{0: User, 1: Regional}
     */
    private function editor(): array
    {
        $regional = Regional::query()->create([
            'name' => 'Regional Teste',
            'slug' => 'regional-teste-serie',
            'is_active' => true,
        ]);
        $user = User::factory()->create([
            'regional_id' => $regional->id,
            'is_super_admin' => true,
        ]);
        session(['nexus.active_regional_id' => $regional->id]);

        return [$user, $regional];
    }

    private function openSundaySeries(Regional $regional, User $user): Event
    {
        return app(EventService::class)->store([
            'regional_id' => $regional->id,
            'title' => 'Verificação regional',
            'event_type_id' => EventType::query()->where('slug', 'reuniao')->value('id'),
            'starts_at' => Carbon::parse('2027-09-26 09:00:00'),
            'ends_at' => Carbon::parse('2027-09-26 11:00:00'),
            'status' => 'published',
            'recurrence_frequency' => 'monthly_nth',
            'recurrence_until' => '2027-12-31',
            'recurrence_config' => [
                'nth' => 4,
                'weekday' => 0,
                'months' => ['type' => 'list', 'list' => [9]],
            ],
        ], $user);
    }
}
