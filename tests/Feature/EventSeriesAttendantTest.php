<?php

namespace Tests\Feature;

use App\Livewire\Agenda\EventForm;
use App\Models\Event;
use App\Models\EventRoleAssignment;
use App\Models\EventRoleTemplate;
use App\Models\EventType;
use App\Models\MinistryServant;
use App\Models\PublicDepartment;
use App\Models\PublicPosition;
use App\Models\Regional;
use App\Models\User;
use App\Services\Agenda\EventAttendantService;
use App\Services\EventService;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class EventSeriesAttendantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-01 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_each_series_date_shows_who_is_marked_and_saves_a_new_choice(): void
    {
        [$user, $regional, $series] = $this->scenario();
        [$first, $second] = $this->dates($series);
        $paulo = MinistryServant::register($regional->id, 'Paulo Mendes', $this->office($regional)->id, '');
        $jose = MinistryServant::register($regional->id, 'José da Silva', $this->office($regional)->id, '');
        $paulo->assignTo($first);
        $this->atende($second, 'Nome antigo');

        $form = Livewire::actingAs($user)
            ->test(EventForm::class, ['event' => $series])
            ->set('tab', 'recurrence')
            ->assertSet('occurrenceAttendants.'.$first->id, (string) $paulo->id)
            ->assertSet('occurrenceAttendants.'.$second->id, 'legacy')
            ->assertSee('Nome antigo (nome livre)')
            ->assertSee('Quem atende em');

        $form->set('occurrenceAttendants.'.$second->id, (string) $jose->id)->assertHasNoErrors();
        $this->assertSame('José da Silva', $this->label($second));
        $this->assertSame($jose->id, data_get($this->assignment($second)?->meta, 'ministry_servant_id'));
        $this->assertSame('Paulo Mendes', $this->label($first));
        $this->assertNull($this->label($series));

        $form->set('occurrenceAttendants.'.$first->id, '')->assertHasNoErrors();
        $this->assertNull($this->label($first));

        $log = Activity::query()->where('event', 'event_attendant_changed')->where('subject_id', $second->id)->firstOrFail();
        $this->assertSame('Nome antigo', $log->properties['before']);
        $this->assertSame('José da Silva', $log->properties['after']);
        $this->assertSame(2, Activity::query()->where('event', 'event_attendant_changed')->count());
    }

    public function test_saving_the_series_keeps_the_marking_of_each_date(): void
    {
        [$user, $regional, $series] = $this->scenario();
        [, $second] = $this->dates($series);
        $paulo = MinistryServant::register($regional->id, 'Paulo Mendes', $this->office($regional)->id, '');

        Livewire::actingAs($user)
            ->test(EventForm::class, ['event' => $series])
            ->set('occurrenceAttendants.'.$second->id, (string) $paulo->id)
            ->set('title', 'Culto para Jovens — novo nome')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $this->assertSame('Paulo Mendes', $this->label($second->fresh()));
    }

    public function test_other_regional_servant_viewer_cancelled_date_and_foreign_date_are_refused(): void
    {
        [$user, $regional, $series] = $this->scenario();
        [$first, $second] = $this->dates($series);
        $service = app(EventAttendantService::class);

        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $outsider = MinistryServant::register($other->id, 'Fora da Regional', $this->office($other)->id, '');
        try {
            $service->assign($first, $outsider->id, $user);
            $this->fail('Servo de outra regional foi aceito.');
        } catch (AuthorizationException) {
        }

        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo('visualizar_evento');
        $paulo = MinistryServant::register($regional->id, 'Paulo Mendes', $this->office($regional)->id, '');
        try {
            $service->assign($first, $paulo->id, $viewer);
            $this->fail('Quem só visualiza conseguiu marcar.');
        } catch (AuthorizationException) {
        }

        $second->update(['status' => 'cancelled']);
        try {
            $service->assign($second->fresh(), $paulo->id, $user);
            $this->fail('Data cancelada aceitou marcação.');
        } catch (AuthorizationException) {
        }

        $otherSeries = $this->series($regional, $user, 'Outra série');
        $foreign = $this->dates($otherSeries)[0];
        $this->expectException(ModelNotFoundException::class);
        Livewire::actingAs($user)
            ->test(EventForm::class, ['event' => $series])
            ->set('occurrenceAttendants.'.$foreign->id, (string) $paulo->id);

        $this->assertSame(0, EventRoleAssignment::query()->count());
    }

    /**
     * @return array{0: User, 1: Regional, 2: Event}
     */
    private function scenario(): array
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CcbReferenceDataSeeder::class);

        $regional = Regional::query()->create(['name' => 'Regional Teste', 'slug' => 'regional-teste', 'is_active' => true]);
        $user = User::factory()->create(['regional_id' => $regional->id, 'is_super_admin' => true]);

        return [$user, $regional, $this->series($regional, $user, 'Culto para Jovens')];
    }

    private function series(Regional $regional, User $user, string $title): Event
    {
        return app(EventService::class)->store([
            'regional_id' => $regional->id,
            'title' => $title,
            'event_type_id' => EventType::query()->where('slug', 'batismo')->value('id'),
            'starts_at' => Carbon::parse('2026-10-10 19:00:00'),
            'ends_at' => Carbon::parse('2026-10-10 21:00:00'),
            'status' => 'published',
            'recurrence_frequency' => 'weekly',
            'recurrence_interval_weeks' => 1,
            'recurrence_until' => '2026-11-07',
        ], $user);
    }

    /**
     * @return list<Event>
     */
    private function dates(Event $series): array
    {
        return Event::query()->where('parent_event_id', $series->id)->orderBy('starts_at')->get()->all();
    }

    private function atende(Event $event, string $label): void
    {
        $event->roleAssignments()->create([
            'event_role_template_id' => EventRoleTemplate::query()->where('slug', 'atende')->value('id'),
            'assignee_label' => $label,
        ]);
    }

    private function assignment(Event $event): ?EventRoleAssignment
    {
        return EventRoleAssignment::query()->where('event_id', $event->id)->first();
    }

    private function label(Event $event): ?string
    {
        return $this->assignment($event)?->assignee_label;
    }

    private function office(Regional $regional): PublicPosition
    {
        $department = PublicDepartment::query()->firstOrCreate(
            ['scope' => PublicDepartment::SCOPE_REGIONAL, 'regional_id' => $regional->id, 'slug' => 'ministerio'],
            ['name' => 'Ministério', 'is_active' => true, 'sort_order' => 10],
        );

        return PublicPosition::query()->firstOrCreate(
            ['public_department_id' => $department->id, 'slug' => 'anciao'],
            ['name' => 'Ancião', 'is_active' => true, 'sort_order' => 10],
        );
    }
}
