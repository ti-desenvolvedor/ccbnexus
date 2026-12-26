<?php

namespace Tests\Feature;

use App\Livewire\Agenda\EventForm;
use App\Livewire\Agenda\EventQuickDrawer;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\User;
use App\Services\Agenda\EventQuickEditor;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class EventQuickEditorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_defaults_for_day_prefill_morning_slot(): void
    {
        $regional = Regional::query()->create([
            'name' => 'Regional A',
            'slug' => 'regional-a',
            'is_active' => true,
        ]);
        EventType::query()->create([
            'name' => 'Reunião',
            'slug' => 'reuniao',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $user = User::factory()->create(['regional_id' => $regional->id]);
        session(['nexus.active_regional_id' => $regional->id]);

        $defaults = app(EventQuickEditor::class)->defaultsForDay($user, '2026-11-15');

        $this->assertSame('2026-11-15T09:00', $defaults['starts_at']);
        $this->assertSame('2026-11-15T11:00', $defaults['ends_at']);
        $this->assertSame($regional->id, $defaults['regional_id']);
    }

    public function test_quick_create_persists_draft_in_scope(): void
    {
        $regional = Regional::query()->create([
            'name' => 'Regional A',
            'slug' => 'regional-a',
            'is_active' => true,
        ]);
        $type = EventType::query()->create([
            'name' => 'Reunião',
            'slug' => 'reuniao',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $user = User::factory()->create(['regional_id' => $regional->id]);
        $user->givePermissionTo(['criar_evento', 'editar_evento', 'visualizar_evento']);
        session(['nexus.active_regional_id' => $regional->id]);
        $this->actingAs($user);

        $event = app(EventQuickEditor::class)->create($user, [
            'title' => 'Culto rápido',
            'starts_at' => '2026-11-15T09:00',
            'ends_at' => '2026-11-15T11:00',
            'event_type_id' => $type->id,
            'status' => 'draft',
            'regional_id' => $regional->id,
        ]);

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Culto rápido',
            'regional_id' => $regional->id,
            'status' => 'draft',
        ]);
    }

    public function test_quick_create_rejects_other_regional(): void
    {
        $a = Regional::query()->create(['name' => 'A', 'slug' => 'a', 'is_active' => true]);
        $b = Regional::query()->create(['name' => 'B', 'slug' => 'b', 'is_active' => true]);
        $type = EventType::query()->create([
            'name' => 'Reunião',
            'slug' => 'reuniao',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $user = User::factory()->create(['regional_id' => $a->id]);
        $user->givePermissionTo(['criar_evento', 'editar_evento', 'visualizar_evento']);
        session(['nexus.active_regional_id' => $a->id]);

        $this->expectException(ValidationException::class);

        app(EventQuickEditor::class)->create($user, [
            'title' => 'Vazado',
            'starts_at' => '2026-11-15T09:00',
            'ends_at' => '2026-11-15T11:00',
            'event_type_id' => $type->id,
            'status' => 'draft',
            'regional_id' => $b->id,
        ]);
    }

    public function test_drawer_save_create_and_update(): void
    {
        $regional = Regional::query()->create([
            'name' => 'Regional A',
            'slug' => 'regional-a',
            'is_active' => true,
        ]);
        $type = EventType::query()->create([
            'name' => 'Reunião',
            'slug' => 'reuniao',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $user = User::factory()->create(['regional_id' => $regional->id]);
        $user->givePermissionTo(['criar_evento', 'editar_evento', 'visualizar_evento']);
        session(['nexus.active_regional_id' => $regional->id]);
        $this->actingAs($user);

        Livewire::test(EventQuickDrawer::class)
            ->dispatch('agenda-quick-create', day: '2026-11-20')
            ->assertSet('open', true)
            ->set('title', 'Novo no drawer')
            ->set('event_type_id', $type->id)
            ->set('status', 'draft')
            ->call('save')
            ->assertSet('open', false);

        $event = Event::query()->where('title', 'Novo no drawer')->first();
        $this->assertNotNull($event);

        Livewire::test(EventQuickDrawer::class)
            ->dispatch('agenda-quick-edit', eventId: $event->id)
            ->assertSet('open', true)
            ->set('title', 'Editado no drawer')
            ->call('save')
            ->assertSet('open', false);

        $this->assertSame('Editado no drawer', $event->fresh()->title);
    }

    public function test_drawer_moves_the_end_when_the_start_date_changes(): void
    {
        $regional = Regional::query()->create([
            'name' => 'Regional A',
            'slug' => 'regional-a',
            'is_active' => true,
        ]);
        $user = User::factory()->create(['regional_id' => $regional->id]);
        $user->givePermissionTo(['criar_evento', 'editar_evento', 'visualizar_evento']);
        session(['nexus.active_regional_id' => $regional->id]);
        $this->actingAs($user);

        Livewire::test(EventQuickDrawer::class)
            ->dispatch('agenda-quick-create', day: '2026-11-20')
            ->set('starts_at', '2026-11-22T09:00')
            ->assertSet('starts_at', '2026-11-22T09:00')
            ->assertSet('ends_at', '2026-11-22T11:00');
    }

    public function test_cannot_quick_edit_event_from_other_regional(): void
    {
        $a = Regional::query()->create(['name' => 'A', 'slug' => 'a', 'is_active' => true]);
        $b = Regional::query()->create(['name' => 'B', 'slug' => 'b', 'is_active' => true]);
        $type = EventType::query()->create([
            'name' => 'Reunião',
            'slug' => 'reuniao',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $owner = User::factory()->create(['regional_id' => $b->id]);
        $intruder = User::factory()->create(['regional_id' => $a->id]);
        $intruder->givePermissionTo(['criar_evento', 'editar_evento', 'visualizar_evento']);

        $event = Event::query()->create([
            'regional_id' => $b->id,
            'title' => 'Evento B',
            'event_type_id' => $type->id,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHours(2),
            'status' => 'draft',
            'is_occurrence' => false,
            'created_by' => $owner->id,
        ]);

        session(['nexus.active_regional_id' => $a->id]);
        $this->actingAs($intruder);

        Livewire::test(EventQuickDrawer::class)
            ->dispatch('agenda-quick-edit', eventId: $event->id)
            ->assertForbidden();
    }

    public function test_event_form_prefills_starts_at_from_query(): void
    {
        $regional = Regional::query()->create([
            'name' => 'Regional A',
            'slug' => 'regional-a',
            'is_active' => true,
        ]);
        $user = User::factory()->create(['regional_id' => $regional->id]);
        $user->givePermissionTo(['criar_evento', 'editar_evento', 'visualizar_evento']);
        session(['nexus.active_regional_id' => $regional->id]);
        $this->actingAs($user);

        $this->get(route('agenda.events.create', [
            'starts_at' => '2026-12-01T14:00',
            'ends_at' => '2026-12-01T16:00',
        ]))->assertOk();

        Livewire::withQueryParams([
            'starts_at' => '2026-12-01T14:00',
            'ends_at' => '2026-12-01T16:00',
        ])->test(EventForm::class)
            ->assertSet('starts_at', '2026-12-01T14:00')
            ->assertSet('ends_at', '2026-12-01T16:00');
    }
}
