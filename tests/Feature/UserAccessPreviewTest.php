<?php

namespace Tests\Feature;

use App\Livewire\Users\UserAccessPreview;
use App\Livewire\Users\UserList;
use App\Models\Regional;
use App\Models\User;
use App\Services\UserAccessPreviewService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class UserAccessPreviewTest extends TestCase
{
    use RefreshDatabase;

    private Regional $home;

    private Regional $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->home = Regional::query()->create(['name' => 'Regional Casa UPV', 'slug' => 'casa-upv', 'is_active' => true]);
        $this->other = Regional::query()->create(['name' => 'Regional Outra UPV', 'slug' => 'outra-upv', 'is_active' => true]);
        session(['nexus.active_regional_id' => $this->home->id]);
    }

    public function test_manager_opens_visualizador_detail_with_read_only_access(): void
    {
        $manager = $this->manager();
        $target = $this->persona('Visualizador', 'Vera Visualizadora');

        $this->actingAs($manager)
            ->get(route('users.show', $target))
            ->assertOk()
            ->assertSee('Acesso do usuário')
            ->assertSee('Vera Visualizadora')
            ->assertSee('Telas e ações')
            ->assertSee('Permissões')
            ->assertSee('Âmbito')
            ->assertSee('Visualizar eventos')
            ->assertSee('visualizar_evento')
            ->assertSeeHtml('data-screen="events"')
            ->assertSeeHtml('data-open="1"')
            ->assertSeeHtml('data-action="edit"')
            ->assertSeeHtml('data-allowed="0"')
            ->assertSee('Editar — não')
            ->assertDontSee(UserAccessPreviewService::SUPER_ADMIN_NOTE);

        Livewire::actingAs($manager)
            ->test(UserAccessPreview::class, ['user' => $target])
            ->assertSee('Lista de Batismos e Diversos')
            ->assertSee('Gerar, conferir escrita e aprovar — não');
    }

    public function test_secretaria_detail_shows_write_actions(): void
    {
        $manager = $this->manager();
        $target = $this->persona('Secretaria', 'Sara Secretaria');

        $this->actingAs($manager)
            ->get(route('users.show', $target))
            ->assertOk()
            ->assertSee('Sara Secretaria')
            ->assertSee('Editar eventos')
            ->assertSeeHtml('data-screen="notices"')
            ->assertSee('Cadastrar e editar')
            ->assertSee('Papel Secretaria');
    }

    public function test_super_admin_detail_explains_flag_access(): void
    {
        $manager = $this->manager();
        $target = User::factory()->create([
            'regional_id' => $this->home->id,
            'name' => 'Super Alvo UPV',
        ]);
        $target->forceFill(['is_super_admin' => true])->save();

        $superViewer = User::factory()->create(['regional_id' => $this->home->id]);
        $superViewer->forceFill(['is_super_admin' => true])->save();

        $this->actingAs($superViewer)
            ->get(route('users.show', $target))
            ->assertOk()
            ->assertSee('Super Alvo UPV')
            ->assertSee(UserAccessPreviewService::SUPER_ADMIN_NOTE)
            ->assertSee('Análise de mensagens');

        $this->actingAs($manager)
            ->get(route('users.show', $target))
            ->assertForbidden()
            ->assertDontSee('Acesso do usuário')
            ->assertDontSee(UserAccessPreviewService::SUPER_ADMIN_NOTE);
    }

    public function test_foreign_regional_user_detail_is_forbidden_without_preview(): void
    {
        $manager = $this->manager();
        $foreign = User::factory()->create([
            'regional_id' => $this->other->id,
            'name' => 'Usuario Outra UPV Unico',
            'email' => 'outra-upv@example.com',
        ]);
        $foreign->assignRole('Visualizador');

        $this->actingAs($manager)
            ->get(route('users.show', $foreign))
            ->assertForbidden()
            ->assertDontSee('Usuario Outra UPV Unico')
            ->assertDontSee('Telas e ações')
            ->assertDontSee('data-access-preview')
            ->assertDontSee('Visualizar eventos');
    }

    public function test_user_without_manage_permission_cannot_open_detail(): void
    {
        $outsider = User::factory()->create(['regional_id' => $this->home->id]);
        $target = $this->persona('Visualizador', 'Alvo Sem Gestor');

        $this->actingAs($outsider)
            ->get(route('users.show', $target))
            ->assertForbidden()
            ->assertDontSee('Telas e ações')
            ->assertDontSee('Alvo Sem Gestor');
    }

    public function test_user_list_links_to_detail_and_keeps_edit(): void
    {
        $manager = $this->manager();
        $target = $this->persona('Visualizador', 'Nome Link UPV');

        Livewire::actingAs($manager)
            ->test(UserList::class)
            ->assertSee('Nome Link UPV')
            ->assertSee('Ver acesso')
            ->assertSee('Editar')
            ->assertSeeHtml(route('users.show', $target))
            ->assertSeeHtml(route('users.edit', $target));
    }

    public function test_direct_permission_label_appears_on_detail(): void
    {
        $manager = $this->manager();
        $target = User::factory()->create([
            'regional_id' => $this->home->id,
            'name' => 'Direto UPV',
        ]);
        Permission::findOrCreate('personificar_usuario', 'web');
        $target->givePermissionTo('personificar_usuario');

        $this->actingAs($manager)
            ->get(route('users.show', $target))
            ->assertOk()
            ->assertSee('Personificar usuário')
            ->assertSee('personificar_usuario')
            ->assertSee('Permissão direta');
    }

    private function manager(): User
    {
        $user = User::factory()->create(['regional_id' => $this->home->id]);
        $user->givePermissionTo('gerenciar_usuarios');

        return $user;
    }

    private function persona(string $role, string $name): User
    {
        $user = User::factory()->create([
            'regional_id' => $this->home->id,
            'name' => $name,
        ]);
        $user->assignRole($role);

        return $user;
    }
}
