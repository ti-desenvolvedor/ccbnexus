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
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class EventDuplicateTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_prefills_a_single_draft_and_saves_a_new_event_with_the_new_time(): void
    {
        [$user, , $source] = $this->scenario();

        $form = Livewire::withQueryParams(['duplicar' => (string) $source->id])
            ->actingAs($user)
            ->test(EventForm::class)
            ->assertSet('title', 'RLM restrita')
            ->assertSet('event_type_id', $source->event_type_id)
            ->assertSet('starts_at', '2026-10-24T08:00')
            ->assertSet('include_on_baptism_list', true)
            ->assertSet('bulletin_audience', 'Para os irmãos Anciães e Diáconos.')
            ->assertSet('recurrence_frequency', null)
            ->assertSet('status', 'draft')
            ->assertSet('duplicatedFromId', $source->id)
            ->assertSee('Cópia de RLM restrita — 24/10/2026 08:00');

        $form->set('title', 'RLM ampliada')
            ->set('starts_at', '2026-10-24T10:00')
            ->set('ends_at', '2026-10-24T12:00')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $copy = Event::query()->where('title', 'RLM ampliada')->firstOrFail();
        $this->assertNotSame($source->id, $copy->id);
        $this->assertSame('2026-10-24 10:00', $copy->starts_at->format('Y-m-d H:i'));
        $this->assertSame('draft', $copy->status);
        $this->assertNull($copy->recurrence_frequency);
        $this->assertSame(0, Event::query()->where('parent_event_id', $copy->id)->count());
        $this->assertSame('Para os irmãos Anciães e Diáconos.', EventService::bulletinAudience($copy));
        $this->assertSame('RLM restrita', $source->fresh()->title);
        $this->assertSame('2026-10-24 08:00', $source->fresh()->starts_at->format('Y-m-d H:i'));

        $log = Activity::query()->where('event', 'event_duplicated')->where('subject_id', $copy->id)->first();
        $this->assertNotNull($log);
        $this->assertSame($source->id, $log->properties['source_event_id']);
        $this->assertSame($user->id, $log->causer_id);
    }

    public function test_a_copy_on_the_same_day_time_and_place_is_refused(): void
    {
        [$user, , $source] = $this->scenario();

        Livewire::withQueryParams(['duplicar' => (string) $source->id])
            ->actingAs($user)
            ->test(EventForm::class)
            ->set('tab', 'people')
            ->call('saveDraft')
            ->assertHasErrors(['starts_at'])
            ->assertSet('tab', 'main');

        $this->assertSame(1, Event::query()->count());
    }

    public function test_edit_form_offers_duplicate_only_to_who_can_create(): void
    {
        [$user, $regional, $source] = $this->scenario();

        Livewire::actingAs($user)
            ->test(EventForm::class, ['event' => $source])
            ->assertSeeHtml('duplicar='.$source->id);

        $editor = User::factory()->create(['regional_id' => $regional->id]);
        $editor->givePermissionTo(['visualizar_evento', 'editar_evento']);
        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::actingAs($editor)
            ->test(EventForm::class, ['event' => $source])
            ->assertOk()
            ->assertSet('title', 'RLM restrita')
            ->assertSee('Salvar')
            ->assertDontSeeHtml('duplicar=');
    }

    public function test_duplicate_is_refused_without_create_or_outside_the_regional(): void
    {
        [, $regional, $source] = $this->scenario();

        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo('visualizar_evento');
        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::withQueryParams(['duplicar' => (string) $source->id])
            ->actingAs($viewer)
            ->test(EventForm::class)
            ->assertForbidden();

        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $outsider = User::factory()->create(['regional_id' => $other->id]);
        $outsider->givePermissionTo(['visualizar_evento', 'criar_evento', 'editar_evento']);
        session(['nexus.active_regional_id' => $other->id]);
        Livewire::withQueryParams(['duplicar' => (string) $source->id])
            ->actingAs($outsider)
            ->test(EventForm::class)
            ->assertForbidden();

        $this->assertSame(1, Event::query()->count());
    }

    /**
     * @return array{0: User, 1: Regional, 2: Event}
     */
    private function scenario(): array
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CcbReferenceDataSeeder::class);

        $regional = Regional::query()->create(['name' => 'Regional Teste', 'slug' => 'regional-teste-'.uniqid(), 'is_active' => true]);
        $user = User::factory()->create(['regional_id' => $regional->id, 'is_super_admin' => true]);

        $source = app(EventService::class)->store([
            'regional_id' => $regional->id,
            'title' => 'RLM restrita',
            'event_type_id' => EventType::query()->where('slug', 'rlm')->value('id'),
            'starts_at' => Carbon::parse('2026-10-24 08:00:00'),
            'ends_at' => Carbon::parse('2026-10-24 09:30:00'),
            'status' => 'published',
            'include_on_baptism_list' => true,
            'bulletin_audience' => 'Para os irmãos Anciães e Diáconos.',
        ], $user);
        $source->update(['recurrence_frequency' => 'weekly', 'recurrence_until' => '2026-11-30']);

        return [$user, $regional, $source->fresh()];
    }
}
