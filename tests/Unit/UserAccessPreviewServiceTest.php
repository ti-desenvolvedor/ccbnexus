<?php

namespace Tests\Unit;

use App\Models\Regional;
use App\Models\ScopedRoleAssignment;
use App\Models\User;
use App\Services\UserAccessPreviewService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserAccessPreviewServiceTest extends TestCase
{
    use RefreshDatabase;

    private UserAccessPreviewService $preview;

    private Regional $home;

    private Regional $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $this->preview = app(UserAccessPreviewService::class);
        $this->home = Regional::query()->create(['name' => 'Regional Casa Preview', 'slug' => 'casa-preview', 'is_active' => true]);
        $this->other = Regional::query()->create(['name' => 'Regional Outra Preview', 'slug' => 'outra-preview', 'is_active' => true]);
    }

    public function test_visualizador_opens_agenda_and_reports_without_edit(): void
    {
        $viewer = $this->manager();
        $target = $this->persona('Visualizador');

        $map = $this->preview->preview($viewer, $target);
        $events = $this->screen($map, 'events');
        $baptism = $this->screen($map, 'baptism-list');
        $notices = $this->screen($map, 'notices');
        $users = $this->screen($map, 'users');

        $this->assertTrue($events['open']);
        $this->assertTrue($this->actionAllowed($events, 'view'));
        $this->assertFalse($this->actionAllowed($events, 'edit'));
        $this->assertFalse($this->actionAllowed($events, 'create'));
        $this->assertTrue($baptism['open']);
        $this->assertTrue($this->actionAllowed($baptism, 'view'));
        $this->assertFalse($this->actionAllowed($baptism, 'write'));
        $this->assertTrue($notices['open']);
        $this->assertFalse($this->actionAllowed($notices, 'write'));
        $this->assertFalse($users['open']);
        $this->assertContains('Visualizar eventos', array_column($map['permissions'], 'label'));
        $this->assertContains('Visualizar relatórios', array_column($map['permissions'], 'label'));
        $this->assertNotContains('Editar eventos', array_column($map['permissions'], 'label'));
        $this->assertNull($map['super_admin_note']);
    }

    public function test_secretaria_can_write_bulletin_and_edit_events(): void
    {
        $viewer = $this->manager();
        $target = $this->persona('Secretaria');

        $map = $this->preview->preview($viewer, $target);
        $events = $this->screen($map, 'events');
        $notices = $this->screen($map, 'notices');
        $baptism = $this->screen($map, 'baptism-list');

        $this->assertTrue($events['open']);
        $this->assertTrue($this->actionAllowed($events, 'edit'));
        $this->assertTrue($this->actionAllowed($events, 'create'));
        $this->assertFalse($this->actionAllowed($events, 'approve'));
        $this->assertTrue($notices['open']);
        $this->assertTrue($this->actionAllowed($notices, 'write'));
        $this->assertTrue($this->actionAllowed($baptism, 'write'));
        $this->assertFalse($this->actionAllowed($baptism, 'delete'));
        $this->assertFalse($this->actionAllowed($this->screen($map, 'agenda-report'), 'delete'));
        $this->assertFalse($this->screen($map, 'users')['open']);
        $this->assertContains('Editar eventos', array_column($map['permissions'], 'label'));
        $this->assertContains('Papel Secretaria', $this->permissionSources($map, 'editar_evento'));
    }

    public function test_super_admin_note_and_all_screens_open(): void
    {
        $viewer = $this->manager();
        $target = User::factory()->create(['regional_id' => $this->home->id]);
        $target->forceFill(['is_super_admin' => true])->save();

        $map = $this->preview->preview($viewer, $target);

        $this->assertTrue($map['is_super_admin']);
        $this->assertSame(UserAccessPreviewService::SUPER_ADMIN_NOTE, $map['super_admin_note']);
        $this->assertSame(count($map['screens']), $map['open_screen_count']);
        $this->assertTrue($this->actionAllowed($this->screen($map, 'events'), 'edit'));
        $this->assertTrue($this->actionAllowed($this->screen($map, 'agenda-report'), 'delete'));
        $this->assertTrue($this->actionAllowed($this->screen($map, 'users'), 'impersonate'));
        $this->assertTrue($this->screen($map, 'messages-analyze')['open']);
    }

    public function test_direct_permission_appears_even_without_role(): void
    {
        $viewer = $this->manager();
        $target = User::factory()->create(['regional_id' => $this->home->id, 'name' => 'Direto Preview']);
        Permission::findOrCreate('personificar_usuario', 'web');
        $target->givePermissionTo('personificar_usuario');

        $map = $this->preview->preview($viewer, $target);
        $row = collect($map['permissions'])->firstWhere('name', 'personificar_usuario');

        $this->assertNotNull($row);
        $this->assertSame('Personificar usuário', $row['label']);
        $this->assertContains('Permissão direta', $row['sources']);
        $this->assertContains('personificar_usuario', array_column($map['permissions'], 'name'));
        $this->assertFalse($this->screen($map, 'users')['open']);
        $this->assertFalse($this->actionAllowed($this->screen($map, 'users'), 'impersonate'));
    }

    public function test_foreign_assignment_regional_is_hidden_from_regional_manager(): void
    {
        $viewer = $this->manager();
        $target = $this->persona('Visualizador');
        ScopedRoleAssignment::query()->create([
            'user_id' => $target->id,
            'role_id' => null,
            'regional_id' => $this->other->id,
            'administration_id' => null,
        ]);

        $map = $this->preview->preview($viewer, $target);

        $this->assertSame(1, $map['hidden_assignment_count']);
        $this->assertSame([], $map['assignments']);
        $encoded = json_encode($map);
        $this->assertIsString($encoded);
        $this->assertStringNotContainsString('Regional Outra Preview', $encoded);
    }

    public function test_preview_does_not_query_per_screen_or_permission(): void
    {
        $viewer = $this->manager();
        $target = $this->persona('Secretaria');
        $this->preview->loadTarget($target);
        $viewer->loadMissing(['administration', 'prayerHouse.administration']);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->preview->preview($viewer, $target);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertLessThan(
            8,
            count($queries),
            'A prévia não deve consultar o banco por tela ou por permissão: '.json_encode(array_column($queries, 'query')),
        );
    }

    private function manager(): User
    {
        $user = User::factory()->create(['regional_id' => $this->home->id]);
        $user->givePermissionTo('gerenciar_usuarios');

        return $user;
    }

    private function persona(string $role): User
    {
        $user = User::factory()->create([
            'regional_id' => $this->home->id,
            'name' => $role.' Preview',
        ]);
        $user->assignRole($role);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $map
     * @return array<string, mixed>
     */
    private function screen(array $map, string $id): array
    {
        $screen = collect($map['screens'])->firstWhere('id', $id);
        $this->assertIsArray($screen);

        return $screen;
    }

    /**
     * @param  array<string, mixed>  $screen
     */
    private function actionAllowed(array $screen, string $key): bool
    {
        $action = collect($screen['actions'])->firstWhere('key', $key);
        $this->assertIsArray($action);

        return (bool) $action['allowed'];
    }

    /**
     * @param  array<string, mixed>  $map
     * @return list<string>
     */
    private function permissionSources(array $map, string $name): array
    {
        $row = collect($map['permissions'])->firstWhere('name', $name);
        $this->assertIsArray($row);

        return $row['sources'];
    }
}
