<?php

namespace Tests\Feature;

use App\Livewire\Secretaria\RegionalNoticeManager;
use App\Livewire\Secretaria\ScheduleChangeManager;
use App\Livewire\Secretaria\SpecialCollectionManager;
use App\Models\Regional;
use App\Models\RegionalScheduleChange;
use App\Models\RegionalSpecialCollection;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SecretariaBulletinCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_collection_create_lists_and_edit_in_active_regional(): void
    {
        [$regional, $editor] = $this->editorWithRegional();
        session(['nexus.active_regional_id' => $regional->id]);
        $this->actingAs($editor);

        Livewire::test(SpecialCollectionManager::class)
            ->assertSee('Data da coleta')
            ->assertSee('Válido de')
            ->assertSee('Válido até')
            ->set('mode', 'programada')
            ->set('title', 'Coleta da Obra')
            ->set('body', 'Texto da coleta especial')
            ->set('collection_on', '2026-11-15')
            ->set('valid_from', '2026-11-01')
            ->set('valid_until', '2026-11-30')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Coleta da Obra')
            ->assertSee('15/11/2026')
            ->assertSee('01/11/2026');

        $row = RegionalSpecialCollection::query()->where('title', 'Coleta da Obra')->firstOrFail();
        $this->assertSame($regional->id, $row->regional_id);

        Livewire::test(SpecialCollectionManager::class)
            ->call('edit', $row->id)
            ->assertSet('editingId', $row->id)
            ->assertSet('title', 'Coleta da Obra')
            ->set('title', 'Coleta atualizada')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Coleta atualizada')
            ->assertDontSee('Coleta da Obra');
    }

    public function test_schedule_change_create_lists_and_edit(): void
    {
        [$regional, $editor] = $this->editorWithRegional();
        session(['nexus.active_regional_id' => $regional->id]);
        $this->actingAs($editor);

        Livewire::test(ScheduleChangeManager::class)
            ->assertSee('Válido de')
            ->assertSee('Válido até')
            ->set('title', 'Culto cancelado')
            ->set('body', 'Não haverá reunião neste dia')
            ->set('change_type', 'cancelamento')
            ->set('valid_from', '2026-12-01')
            ->set('valid_until', '2026-12-01')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Culto cancelado')
            ->assertSee('Cancelamento');

        $row = RegionalScheduleChange::query()->where('title', 'Culto cancelado')->firstOrFail();

        Livewire::test(ScheduleChangeManager::class)
            ->call('edit', $row->id)
            ->assertSet('change_type', 'cancelamento')
            ->set('title', 'Culto transferido')
            ->set('change_type', 'horario')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Culto transferido')
            ->assertSee('Horário');
    }

    public function test_notice_edit_still_works_with_date_labels(): void
    {
        [$regional, $editor] = $this->editorWithRegional();
        session(['nexus.active_regional_id' => $regional->id]);
        $this->actingAs($editor);

        Livewire::test(RegionalNoticeManager::class)
            ->assertSee('Válido de')
            ->assertSee('Buscar')
            ->set('title', 'Aviso de teste')
            ->set('body', 'Corpo do aviso')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Aviso de teste')
            ->assertSee('Editar');
    }

    public function test_notice_list_filters_by_search_and_kind(): void
    {
        [$regional, $editor] = $this->editorWithRegional();
        session(['nexus.active_regional_id' => $regional->id]);
        $this->actingAs($editor);

        \App\Models\RegionalNotice::query()->create([
            'regional_id' => $regional->id,
            'title' => 'Permanente Halloween',
            'body' => 'Texto permanente',
            'category' => 'circular',
            'valid_from' => now()->toDateString(),
            'valid_until' => now()->addYear()->toDateString(),
            'is_active' => true,
            'is_standing' => true,
            'sort_order' => 10,
        ]);
        \App\Models\RegionalNotice::query()->create([
            'regional_id' => $regional->id,
            'title' => 'Aviso datado especial',
            'body' => 'Só com vigência',
            'category' => 'geral',
            'valid_from' => now()->toDateString(),
            'valid_until' => now()->addDays(10)->toDateString(),
            'is_active' => true,
            'is_standing' => false,
            'sort_order' => 20,
        ]);

        Livewire::test(RegionalNoticeManager::class)
            ->set('search', 'Halloween')
            ->assertSee('Permanente Halloween')
            ->assertDontSee('Aviso datado especial')
            ->set('search', '')
            ->set('kindFilter', 'dated')
            ->assertSee('Aviso datado especial')
            ->assertDontSee('Permanente Halloween');
    }

    public function test_without_active_regional_shows_warning_and_blocks_save(): void
    {
        Regional::query()->create(['name' => 'Regional A', 'slug' => 'a-'.uniqid(), 'is_active' => true]);
        Regional::query()->create(['name' => 'Regional B', 'slug' => 'b-'.uniqid(), 'is_active' => true]);
        $editor = User::factory()->create([
            'regional_id' => null,
            'is_super_admin' => true,
        ]);
        session()->forget('nexus.active_regional_id');
        $this->actingAs($editor);

        Livewire::test(SpecialCollectionManager::class)
            ->assertSee('Selecione uma regional no topo')
            ->assertSee('Nenhuma coleta neste contexto')
            ->set('title', 'Sem contexto')
            ->set('body', 'Não deve gravar')
            ->call('save')
            ->assertForbidden();

        $this->assertDatabaseCount('regional_special_collections', 0);
    }

    /**
     * @return array{0: Regional, 1: User}
     */
    protected function editorWithRegional(): array
    {
        $regional = Regional::query()->create([
            'name' => 'Regional Embu',
            'slug' => 'embu-'.uniqid(),
            'is_active' => true,
        ]);
        $editor = User::factory()->create(['regional_id' => $regional->id]);
        $editor->givePermissionTo(['visualizar_relatorios', 'editar_evento']);

        return [$regional, $editor];
    }
}
