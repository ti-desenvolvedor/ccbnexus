<?php

namespace Tests\Feature;

use App\Livewire\Agenda\EventBulkDelete;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EventBulkDeleteTest extends TestCase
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

    public function test_page_requires_the_delete_permission(): void
    {
        $editor = $this->user(['visualizar_evento', 'editar_evento']);
        $this->actingAs($editor)->get(route('agenda.events.bulk-delete'))->assertForbidden();

        $admin = $this->user(['visualizar_evento', 'excluir_evento']);
        $this->actingAs($admin)->get(route('agenda.events.bulk-delete'))->assertOk()->assertSee('Excluir eventos em lote');
    }

    public function test_search_selects_and_deletes_with_reason_and_audit(): void
    {
        $admin = $this->user(['visualizar_evento', 'excluir_evento']);
        $keep = $this->event('Ensaio regional', '2027-01-10 19:00');
        $first = $this->event('Batismo Jardim', '2027-01-11 19:00');
        $second = $this->event('Batismo Centro', '2027-01-12 19:00');

        $page = Livewire::actingAs($admin)
            ->test(EventBulkDelete::class)
            ->set('search', 'Batismo')
            ->assertSee('Batismo Jardim')
            ->assertSee('Batismo Centro')
            ->assertDontSee('Ensaio regional')
            ->call('selectIds', [$first->id, $second->id])
            ->set('reason', 'x')
            ->call('deleteSelected')
            ->assertHasErrors('reason');

        $this->assertSame(3, Event::query()->count());

        $page->set('reason', 'Cadastrados em duplicado')
            ->call('deleteSelected')
            ->assertHasNoErrors()
            ->assertSee('2 eventos excluídos.');

        $this->assertModelMissing($first);
        $this->assertModelMissing($second);
        $this->assertModelExists($keep);
        $this->assertDatabaseHas('activity_log', [
            'event' => 'bulk_deleted',
            'subject_id' => $first->id,
            'causer_id' => $admin->id,
        ]);
    }

    public function test_duplicates_suggest_the_later_copies_and_keep_the_first(): void
    {
        $admin = $this->user(['visualizar_evento', 'excluir_evento']);
        $original = $this->event('Batismo', '2027-02-07 18:00');
        $copy = $this->event('Batismo', '2027-02-07 18:00');
        $other = $this->event('Batismo', '2027-02-14 18:00');

        Livewire::actingAs($admin)
            ->test(EventBulkDelete::class)
            ->call('setTab', 'duplicados')
            ->assertSee('1 grupo de duplicados.')
            ->assertSee('Selecionar sugeridos (1)')
            ->call('selectIds', [$copy->id])
            ->assertSet('selected', [$copy->id])
            ->set('reason', 'Duplicado pela importação')
            ->call('deleteSelected')
            ->assertHasNoErrors();

        $this->assertModelExists($original);
        $this->assertModelMissing($copy);
        $this->assertModelExists($other);
    }

    public function test_series_dates_are_never_suggested_nor_deleted(): void
    {
        $admin = $this->user(['visualizar_evento', 'excluir_evento']);
        $series = $this->event('Culto', '2027-03-01 19:30', ['recurrence_frequency' => 'weekly']);
        $date = $this->event('Culto', '2027-03-08 19:30', ['parent_event_id' => $series->id, 'is_occurrence' => true]);
        $copy = $this->event('Culto', '2027-03-08 19:30');

        Livewire::actingAs($admin)
            ->test(EventBulkDelete::class)
            ->call('setTab', 'duplicados')
            ->assertSee('Selecionar sugeridos (1)')
            ->call('selectIds', [$date->id])
            ->set('reason', 'Tentativa de excluir data da série')
            ->call('deleteSelected')
            ->assertHasErrors('selected');

        $this->assertModelExists($date);
        $this->assertModelExists($copy);
    }

    public function test_events_of_another_regional_cannot_be_deleted(): void
    {
        $admin = $this->user(['visualizar_evento', 'excluir_evento']);
        $other = Regional::query()->create(['name' => 'Regional Vizinha', 'slug' => 'regional-vizinha', 'is_active' => true]);
        $foreign = $this->event('Batismo vizinho', '2027-01-11 19:00', ['regional_id' => $other->id]);

        Livewire::actingAs($admin)
            ->test(EventBulkDelete::class)
            ->set('search', 'vizinho')
            ->assertDontSee('Batismo vizinho')
            ->call('selectIds', [$foreign->id])
            ->set('reason', 'Tentando cruzar regional')
            ->call('deleteSelected')
            ->assertForbidden();

        $this->assertModelExists($foreign);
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
    protected function event(string $title, string $startsAt, array $overrides = []): Event
    {
        return Event::query()->create(array_merge([
            'regional_id' => $this->regional->id,
            'title' => $title,
            'event_type_id' => EventType::query()->where('slug', 'batismo')->value('id'),
            'starts_at' => Carbon::parse($startsAt),
            'ends_at' => Carbon::parse($startsAt)->addHours(2),
            'status' => 'published',
            'created_by' => User::query()->value('id'),
        ], $overrides));
    }
}
