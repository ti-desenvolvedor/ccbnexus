<?php

namespace Tests\Feature;

use App\Livewire\Secretaria\WaGroupsBoard;
use App\Models\Regional;
use App\Models\User;
use App\Models\WhatsAppGroup;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WhatsAppGroupManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_edit_deactivate_and_delete_group_in_active_regional(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $regional = Regional::query()->create([
            'name' => 'Regional WA',
            'slug' => 'regional-wa',
            'is_active' => true,
        ]);
        $other = Regional::query()->create([
            'name' => 'Outra Regional',
            'slug' => 'outra-regional',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'regional_id' => $regional->id,
            'is_super_admin' => true,
        ]);

        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)
            ->test(WaGroupsBoard::class)
            ->set('name', 'Ministério')
            ->set('invite_hint', 'Link interno')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Grupo guardado.');

        $group = WhatsAppGroup::query()->where('regional_id', $regional->id)->first();
        $this->assertNotNull($group);
        $this->assertSame('Ministério', $group->name);
        $this->assertTrue($group->is_active);

        Livewire::actingAs($user)
            ->test(WaGroupsBoard::class)
            ->call('edit', $group->id)
            ->assertSet('editingId', $group->id)
            ->set('name', 'Ministério Regional')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Ministério Regional', $group->fresh()->name);

        Livewire::actingAs($user)
            ->test(WaGroupsBoard::class)
            ->call('toggleActive', $group->id)
            ->assertHasNoErrors();

        $this->assertFalse($group->fresh()->is_active);

        Livewire::actingAs($user)
            ->test(WaGroupsBoard::class)
            ->call('delete', $group->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('whatsapp_groups', ['id' => $group->id]);

        WhatsAppGroup::query()->create([
            'regional_id' => $other->id,
            'name' => 'Grupo alheio',
            'slug' => 'grupo-alheio',
            'is_active' => true,
        ]);

        Livewire::actingAs($user)
            ->test(WaGroupsBoard::class)
            ->assertDontSee('Grupo alheio');
    }

    public function test_page_requires_secretaria_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('secretaria.whatsapp-groups'))
            ->assertForbidden();

        Livewire::actingAs($user)
            ->test(WaGroupsBoard::class)
            ->assertForbidden();
    }

    public function test_http_page_renders_without_500(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $regional = Regional::query()->create([
            'name' => 'Regional WA HTTP',
            'slug' => 'regional-wa-http',
            'is_active' => true,
        ]);
        $user = User::factory()->create([
            'regional_id' => $regional->id,
            'is_super_admin' => true,
        ]);
        WhatsAppGroup::query()->create([
            'regional_id' => $regional->id,
            'name' => 'Grupo HTTP',
            'slug' => 'grupo-http',
            'is_active' => true,
        ]);

        session(['nexus.active_regional_id' => $regional->id]);

        $this->actingAs($user)
            ->get(route('secretaria.whatsapp-groups'))
            ->assertOk()
            ->assertSee('Grupos WhatsApp', false)
            ->assertSee('Grupo HTTP', false)
            ->assertDontSee('ERRO DO SERVIDOR', false);
    }
}
