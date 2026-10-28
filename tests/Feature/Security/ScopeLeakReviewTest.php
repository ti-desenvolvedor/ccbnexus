<?php

namespace Tests\Feature\Security;

use App\Livewire\Access\AccessRequestList;
use App\Livewire\Secretaria\MarkingsReportPage;
use App\Livewire\Secretaria\MinistryServantsPage;
use App\Livewire\Secretaria\RegionalNoticeManager;
use App\Livewire\Secretaria\ScheduleChangeManager;
use App\Livewire\Secretaria\SpecialCollectionManager;
use App\Models\AccessRequest;
use App\Models\Event;
use App\Models\Regional;
use App\Models\RegionalScheduleChange;
use App\Models\RegionalSpecialCollection;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ScopeLeakReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_report_viewer_cannot_write_secretaria(): void
    {
        $regional = $this->regional('A');
        $viewer = $this->user($regional, ['visualizar_relatorios']);
        session(['nexus.active_regional_id' => $regional->id]);

        $this->actingAs($viewer);

        Livewire::test(RegionalNoticeManager::class)
            ->set('title', 'Aviso indevido')
            ->set('body', 'Texto')
            ->call('save')
            ->assertForbidden();

        Livewire::test(MinistryServantsPage::class)
            ->set('servant_name', 'José')
            ->call('save')
            ->assertForbidden();

        Livewire::test(MarkingsReportPage::class)
            ->set('servant_name', 'José')
            ->call('saveServant')
            ->assertForbidden();

        $this->assertDatabaseCount('regional_notices', 0);
    }

    public function test_editor_can_save_regional_notice_in_own_scope(): void
    {
        $regional = $this->regional('A');
        $editor = $this->user($regional, ['visualizar_relatorios', 'editar_evento']);
        session(['nexus.active_regional_id' => $regional->id]);

        $this->actingAs($editor);

        Livewire::test(RegionalNoticeManager::class)
            ->set('title', 'Aviso da regional')
            ->set('body', 'Texto operacional')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('regional_notices', [
            'regional_id' => $regional->id,
            'title' => 'Aviso da regional',
        ]);
    }

    public function test_approver_cannot_update_access_request_from_another_regional(): void
    {
        $home = $this->regional('Casa');
        $other = $this->regional('Outra');
        $approver = $this->user($home, ['aprovar_acesso']);
        $request = AccessRequest::query()->create([
            'name' => 'Pedido alheio',
            'email' => 'alheio@example.com',
            'status' => 'pending',
            'regional_id' => $other->id,
        ]);

        $this->actingAs($approver);

        $this->assertFalse($approver->can('update', $request));

        Livewire::test(AccessRequestList::class)
            ->set('review_note', 'não é desta regional')
            ->call('approve', $request->id)
            ->assertForbidden();

        $this->assertSame('pending', $request->fresh()->status);
    }

    public function test_event_without_regional_is_invisible_to_scoped_user(): void
    {
        $regional = $this->regional('A');
        $user = $this->user($regional, ['visualizar_evento']);
        $event = Event::query()->create([
            'title' => 'Sem dono',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'status' => 'published',
        ]);

        $this->assertFalse($user->can('view', $event));
        $this->assertFalse($user->can('update', $event));
    }

    public function test_editor_cannot_edit_collection_or_change_from_another_regional(): void
    {
        $home = $this->regional('Casa');
        $other = $this->regional('Outra');
        $editor = $this->user($home, ['visualizar_relatorios', 'editar_evento']);
        $collection = RegionalSpecialCollection::query()->create([
            'regional_id' => $other->id,
            'mode' => 'programada',
            'title' => 'Coleta alheia',
            'body' => 'Texto',
            'valid_from' => now()->toDateString(),
            'valid_until' => now()->addDays(7)->toDateString(),
            'is_active' => true,
        ]);
        $change = RegionalScheduleChange::query()->create([
            'regional_id' => $other->id,
            'change_type' => 'cancelamento',
            'title' => 'Cancelamento alheio',
            'body' => 'Texto',
            'valid_from' => now()->toDateString(),
            'valid_until' => now()->addDays(7)->toDateString(),
            'is_active' => true,
        ]);

        session(['nexus.active_regional_id' => $home->id]);
        $this->actingAs($editor);

        try {
            Livewire::test(SpecialCollectionManager::class)->call('edit', $collection->id);
            $this->fail('Esperava ModelNotFoundException ao editar coleta de outra regional.');
        } catch (ModelNotFoundException $e) {
            $this->assertSame(RegionalSpecialCollection::class, $e->getModel());
        }

        try {
            Livewire::test(ScheduleChangeManager::class)->call('edit', $change->id);
            $this->fail('Esperava ModelNotFoundException ao editar alteração de outra regional.');
        } catch (ModelNotFoundException $e) {
            $this->assertSame(RegionalScheduleChange::class, $e->getModel());
        }
    }

    /**
     * @param  list<string>  $permissions
     */
    protected function user(Regional $regional, array $permissions): User
    {
        $user = User::factory()->create(['regional_id' => $regional->id]);
        $user->givePermissionTo($permissions);

        return $user;
    }

    protected function regional(string $name): Regional
    {
        return Regional::query()->create([
            'name' => 'Regional '.$name,
            'slug' => 'regional-'.strtolower($name).'-'.uniqid(),
            'is_active' => true,
        ]);
    }
}
