<?php

namespace Tests\Feature;

use App\Livewire\Access\AccessRequestList;
use App\Livewire\Agenda\ApprovalsQueue;
use App\Livewire\Agenda\EventBulkDelete;
use App\Livewire\Agenda\EventBulkEdit;
use App\Livewire\Agenda\EventForm;
use App\Livewire\Agenda\EventImportWizard;
use App\Livewire\Agenda\EventList;
use App\Livewire\Infrastructure\RoomReservationList;
use App\Livewire\Secretaria\AgendaReportPage;
use App\Livewire\Secretaria\MarkingsReportPage;
use App\Livewire\Secretaria\RegionalNoticeManager;
use App\Livewire\Secretaria\WaGroupsBoard;
use App\Livewire\Shell\WelcomeTour;
use App\Livewire\Users\UserList;
use App\Models\AccessRequest;
use App\Models\Regional;
use App\Models\User;
use App\Support\NexusShellCommands;
use App\Support\NexusTutorials;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class TutorialCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected Regional $home;

    protected Regional $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->home = Regional::query()->create(['name' => 'Regional Casa', 'slug' => 'regional-casa', 'is_active' => true]);
        $this->other = Regional::query()->create(['name' => 'Regional Outra', 'slug' => 'regional-outra', 'is_active' => true]);
        session(['nexus.active_regional_id' => $this->home->id]);
    }

    public function test_every_catalog_id_has_a_start_path(): void
    {
        $admin = $this->userWith($this->allTutorialPermissions());

        $listed = NexusTutorials::forUser($admin);
        $this->assertSame(NexusTutorials::IDS, array_column($listed, 'id'));

        foreach ($listed as $tutorial) {
            if ($tutorial['id'] === NexusTutorials::PANEL) {
                $this->assertNull($tutorial['href']);

                continue;
            }

            $this->assertNotEmpty($tutorial['href'], $tutorial['id'].' precisa de uma tela para começar.');
            $this->assertStringContainsString('tour='.$tutorial['id'], $tutorial['href']);
        }
    }

    public function test_new_tutorials_are_listed_only_with_the_screen_permission(): void
    {
        $cases = [
            NexusTutorials::AGENDA => ['visualizar_evento'],
            NexusTutorials::EVENT_BULK_EDIT => ['editar_evento'],
            NexusTutorials::EVENT_BULK_DELETE => ['excluir_evento'],
            NexusTutorials::EVENT_IMPORT => ['importar_eventos', 'criar_evento'],
            NexusTutorials::RESERVATIONS => ['criar_reserva_sala'],
            NexusTutorials::ACCESS_REQUESTS => ['aprovar_acesso'],
            NexusTutorials::APPROVALS => ['aprovar_evento'],
            NexusTutorials::AGENDA_REPORT => ['visualizar_relatorios'],
            NexusTutorials::MARKINGS => ['visualizar_relatorios'],
            NexusTutorials::SECRETARIA_BULLETIN => ['editar_evento'],
            NexusTutorials::WHATSAPP_GROUPS => ['gerenciar_avisos'],
            NexusTutorials::USERS => ['gerenciar_usuarios'],
        ];

        $palette = [
            NexusTutorials::AGENDA => 'agenda-tutorial',
            NexusTutorials::EVENT_BULK_EDIT => 'bulk-edit-tutorial',
            NexusTutorials::EVENT_BULK_DELETE => 'bulk-delete-tutorial',
            NexusTutorials::EVENT_IMPORT => 'import-tutorial',
            NexusTutorials::RESERVATIONS => 'reservations-tutorial',
            NexusTutorials::ACCESS_REQUESTS => 'access-tutorial',
            NexusTutorials::APPROVALS => 'approvals-tutorial',
            NexusTutorials::AGENDA_REPORT => 'agenda-report-tutorial',
            NexusTutorials::MARKINGS => 'markings-tutorial',
            NexusTutorials::SECRETARIA_BULLETIN => 'bulletin-tutorial',
            NexusTutorials::WHATSAPP_GROUPS => 'whatsapp-groups-tutorial',
            NexusTutorials::USERS => 'users-tutorial',
        ];

        $outsider = $this->userWith([]);

        foreach ($cases as $id => $permissions) {
            $holder = $this->userWith($permissions);
            $this->assertContains($id, array_column(NexusTutorials::forUser($holder), 'id'), $id);
            $this->assertNotContains($id, array_column(NexusTutorials::forUser($outsider), 'id'), $id.' sem permissão');
            $this->assertNotNull(collect(NexusShellCommands::forUser($holder))->firstWhere('id', $palette[$id]), $palette[$id]);
            $this->assertNull(collect(NexusShellCommands::forUser($outsider))->firstWhere('id', $palette[$id]), $palette[$id].' na busca');
        }

        $importerWithoutCreate = $this->userWith(['importar_eventos']);
        $this->assertNotContains(NexusTutorials::EVENT_IMPORT, array_column(NexusTutorials::forUser($importerWithoutCreate), 'id'));
        $this->assertNull(collect(NexusShellCommands::forUser($importerWithoutCreate))->firstWhere('id', 'import-tutorial'));

        Livewire::actingAs($outsider)
            ->test(WelcomeTour::class)
            ->assertDontSee('Tutorial: usar a agenda')
            ->assertDontSee('Tutorial: relatório da agenda')
            ->assertDontSee('Tutorial: usuários e acessos')
            ->assertDontSee('Tutorial: pedidos de acesso');
    }

    public function test_other_regional_user_without_permission_does_not_see_or_open_tutorials(): void
    {
        $foreign = User::factory()->create(['regional_id' => $this->other->id]);

        $this->assertSame([NexusTutorials::PANEL], array_column(NexusTutorials::forUser($foreign), 'id'));
        $this->assertNull(collect(NexusShellCommands::forUser($foreign))->firstWhere('id', 'agenda-report-tutorial'));
        $this->assertNull(collect(NexusShellCommands::forUser($foreign))->firstWhere('id', 'whatsapp-groups-tutorial'));

        $this->actingAs($foreign)->get(route('secretaria.agenda-report', ['tour' => NexusTutorials::AGENDA_REPORT]))->assertForbidden();
        $this->actingAs($foreign)->get(route('secretaria.whatsapp-groups', ['tour' => NexusTutorials::WHATSAPP_GROUPS]))->assertForbidden();
        $this->actingAs($foreign)->get(route('agenda.events.bulk-edit', ['tour' => NexusTutorials::EVENT_BULK_EDIT]))->assertForbidden();
        $this->actingAs($foreign)->get(route('users.index', ['tour' => NexusTutorials::USERS]))->assertForbidden();
        $this->actingAs($foreign)->get(route('access.requests.index', ['tour' => NexusTutorials::ACCESS_REQUESTS]))->assertForbidden();
        $this->assertNull(collect(NexusShellCommands::forUser($foreign))->firstWhere('id', 'users-tutorial'));
        $this->assertNull(collect(NexusShellCommands::forUser($foreign))->firstWhere('id', 'access-tutorial'));

        foreach ($this->tutorialHrefs() as $id => $href) {
            $this->actingAs($foreign)->get($href)->assertForbidden();
            $this->assertFalse(NexusTutorials::canOpen($id, $foreign), $id);
        }

        Livewire::actingAs($foreign)
            ->test(WelcomeTour::class)
            ->assertSee('Tour pelo painel')
            ->assertDontSee('Tutorial: usar a agenda')
            ->assertDontSee('Demonstração: cadastrar um evento')
            ->assertDontSee('Tutorial: pedidos de acesso')
            ->assertDontSee('Tutorial: usuários e acessos')
            ->assertDontSee('Tutorial: Lista de Batismos e Diversos');
    }

    public function test_tutorial_copy_does_not_name_another_regional(): void
    {
        $holder = $this->userWith($this->allTutorialPermissions());

        foreach (NexusTutorials::forUser($holder) as $tutorial) {
            $this->assertStringNotContainsString($this->other->name, $tutorial['title'].$tutorial['description']);
            $this->assertStringNotContainsString($this->home->name, $tutorial['title'].$tutorial['description']);
        }
    }

    public function test_completing_a_new_tutorial_marks_it_seen(): void
    {
        $user = $this->userWith(['visualizar_evento']);

        Livewire::actingAs($user)
            ->test(WelcomeTour::class)
            ->dispatch('nexus-tour-finished', outcome: 'completed', tour: NexusTutorials::AGENDA);

        $this->assertArrayHasKey(NexusTutorials::AGENDA, $user->refresh()->tutorialsSeen());
        $this->assertTrue($user->needsOnboarding());
    }

    public function test_pages_carry_tutorial_anchors_and_the_help_button(): void
    {
        $user = $this->userWith($this->allTutorialPermissions());
        $this->actingAs($user);

        Livewire::test(EventList::class)
            ->assertSee('Como usar esta tela')
            ->assertSeeHtml('data-tour="agenda-page"')
            ->assertSeeHtml('data-tour="agenda-views"')
            ->assertSeeHtml('data-tour="agenda-filters"');

        Livewire::test(EventForm::class)
            ->assertSeeHtml('data-tour="event-form"')
            ->assertSeeHtml('data-tour-live="0"')
            ->assertSeeHtml('data-tour="event-title"')
            ->assertSeeHtml('data-tour="event-tabs"');

        Livewire::test(EventBulkEdit::class)
            ->assertSee('Como usar esta tela')
            ->assertSeeHtml('data-tour="bulk-edit-page"')
            ->assertSeeHtml('data-tour="bulk-edit-modes"')
            ->assertSeeHtml('data-tour="bulk-edit-empty"');

        Livewire::test(EventBulkDelete::class)
            ->assertSee('Como usar esta tela')
            ->assertSeeHtml('data-tour="bulk-delete-page"')
            ->assertSeeHtml('data-tour="bulk-delete-tabs"')
            ->assertSeeHtml('data-tour="bulk-delete-empty"');

        Livewire::test(EventImportWizard::class)
            ->assertSee('Como usar esta tela')
            ->assertSeeHtml('data-tour="import-page"')
            ->assertSeeHtml('data-tour="import-steps"')
            ->assertSeeHtml('data-tour="import-drop"');

        Livewire::test(RoomReservationList::class)
            ->assertSee('Como usar esta tela')
            ->assertSeeHtml('data-tour="reservations-page"')
            ->assertSeeHtml('data-tour="reservations-empty"');

        Livewire::test(AccessRequestList::class)
            ->assertSee('Como usar esta tela')
            ->assertSeeHtml('data-tour="access-page"')
            ->assertSeeHtml('data-tour="access-empty"');

        Livewire::test(ApprovalsQueue::class)
            ->assertSee('Como usar esta tela')
            ->assertSeeHtml('data-tour="approvals-page"')
            ->assertSeeHtml('data-tour="approvals-empty"');

        Livewire::test(AgendaReportPage::class)
            ->assertSee('Como usar esta tela')
            ->assertSeeHtml('data-tour="agenda-report-page"')
            ->assertSeeHtml('data-tour="agenda-report-config"');

        Livewire::test(MarkingsReportPage::class)
            ->assertSee('Como usar esta tela')
            ->assertSeeHtml('data-tour="markings-page"')
            ->assertSeeHtml('data-tour="markings-filters"');

        Livewire::test(RegionalNoticeManager::class)
            ->assertSee('Como usar esta tela')
            ->assertSeeHtml('data-tour="notices-page"')
            ->assertSeeHtml('data-tour="notices-form"');

        Livewire::test(WaGroupsBoard::class)
            ->assertSee('Como usar esta tela')
            ->assertSeeHtml('data-tour="wa-groups-page"')
            ->assertSeeHtml('data-tour="wa-groups-form"');

        Livewire::test(UserList::class)
            ->assertSee('Como usar esta tela')
            ->assertSeeHtml('data-tour="users-page"')
            ->assertSeeHtml('data-tour="users-search"');
    }

    public function test_user_edit_page_carries_scoped_anchor_and_help_button(): void
    {
        $manager = $this->userWith(['gerenciar_usuarios']);
        $target = User::factory()->create([
            'regional_id' => $this->home->id,
            'name' => 'Ficha Alvo',
        ]);
        $outsider = $this->userWith([]);

        $this->actingAs($manager)
            ->get(route('users.edit', ['user' => $target, 'tour' => NexusTutorials::USERS]))
            ->assertOk()
            ->assertSee('Como usar esta tela')
            ->assertSeeHtml('data-tour="user-form"')
            ->assertSeeHtml('data-tour="user-name"')
            ->assertSeeHtml('data-tour="users-scoped"');

        $this->assertNotContains(NexusTutorials::USERS, array_column(NexusTutorials::forUser($outsider), 'id'));
        $this->assertNull(collect(NexusShellCommands::forUser($outsider))->firstWhere('id', 'users-tutorial'));
        $this->actingAs($outsider)->get(route('users.index', ['tour' => NexusTutorials::USERS]))->assertForbidden();
        $this->actingAs($outsider)->get(route('users.edit', $target))->assertForbidden();
    }

    public function test_access_and_users_tutorials_follow_real_screen_access(): void
    {
        $facilitator = $this->userWith(['atuar_como_facilitador']);
        $approver = $this->userWith(['aprovar_acesso']);
        $manager = $this->userWith(['gerenciar_usuarios']);
        $super = User::factory()->create([
            'regional_id' => $this->home->id,
            'is_super_admin' => true,
        ]);
        $foreignApprover = User::factory()->create(['regional_id' => $this->other->id]);
        Permission::findOrCreate('aprovar_acesso', 'web');
        $foreignApprover->givePermissionTo('aprovar_acesso');
        $foreignManager = User::factory()->create(['regional_id' => $this->other->id]);
        Permission::findOrCreate('gerenciar_usuarios', 'web');
        $foreignManager->givePermissionTo('gerenciar_usuarios');
        $homeUser = User::factory()->create([
            'regional_id' => $this->home->id,
            'name' => 'Usuario Casa Unico',
        ]);
        $foreignUser = User::factory()->create([
            'regional_id' => $this->other->id,
            'name' => 'Usuario Outra Unico',
        ]);

        AccessRequest::query()->create([
            'name' => 'Pedido Casa Unico',
            'email' => 'pedido-casa@example.com',
            'status' => 'pending',
            'regional_id' => $this->home->id,
        ]);
        AccessRequest::query()->create([
            'name' => 'Pedido Outra Unico',
            'email' => 'pedido-outra@example.com',
            'status' => 'pending',
            'regional_id' => $this->other->id,
        ]);

        $this->assertNotContains(NexusTutorials::ACCESS_REQUESTS, array_column(NexusTutorials::forUser($facilitator), 'id'));
        $this->assertNotContains(NexusTutorials::USERS, array_column(NexusTutorials::forUser($facilitator), 'id'));
        $this->assertNull(collect(NexusShellCommands::forUser($facilitator))->firstWhere('id', 'access-tutorial'));
        $this->assertNull(collect(NexusShellCommands::forUser($facilitator))->firstWhere('id', 'users-tutorial'));
        Livewire::actingAs($facilitator)
            ->test(WelcomeTour::class)
            ->assertDontSee('Tutorial: pedidos de acesso')
            ->assertDontSee('Tutorial: usuários e acessos')
            ->assertDontSeeHtml('access-requests')
            ->assertDontSeeHtml('users-access');
        $this->actingAs($facilitator)->get(route('access.requests.index', ['tour' => NexusTutorials::ACCESS_REQUESTS]))->assertForbidden();
        $this->actingAs($facilitator)->get(route('users.index', ['tour' => NexusTutorials::USERS]))->assertForbidden();

        $this->assertContains(NexusTutorials::ACCESS_REQUESTS, array_column(NexusTutorials::forUser($approver), 'id'));
        $this->assertNotContains(NexusTutorials::USERS, array_column(NexusTutorials::forUser($approver), 'id'));
        $this->assertNotNull(collect(NexusShellCommands::forUser($approver))->firstWhere('id', 'access-tutorial'));
        Livewire::actingAs($approver)
            ->test(WelcomeTour::class)
            ->assertSee('Tutorial: pedidos de acesso')
            ->assertSeeHtml('access-requests')
            ->assertDontSee('Tutorial: usuários e acessos');
        $this->actingAs($approver)
            ->get(route('access.requests.index', ['tour' => NexusTutorials::ACCESS_REQUESTS]))
            ->assertOk()
            ->assertSee('Como usar esta tela');
        Livewire::actingAs($approver)
            ->test(AccessRequestList::class)
            ->assertSee('Pedido Casa Unico')
            ->assertDontSee('Pedido Outra Unico');

        $this->assertContains(NexusTutorials::USERS, array_column(NexusTutorials::forUser($manager), 'id'));
        $this->assertNotContains(NexusTutorials::ACCESS_REQUESTS, array_column(NexusTutorials::forUser($manager), 'id'));
        $this->assertNotNull(collect(NexusShellCommands::forUser($manager))->firstWhere('id', 'users-tutorial'));
        Livewire::actingAs($manager)
            ->test(WelcomeTour::class)
            ->assertSee('Tutorial: usuários e acessos')
            ->assertSeeHtml('users-access')
            ->assertDontSee('Tutorial: pedidos de acesso');
        $this->actingAs($manager)
            ->get(route('users.index', ['tour' => NexusTutorials::USERS]))
            ->assertOk()
            ->assertSee('Como usar esta tela')
            ->assertSee('Usuario Casa Unico')
            ->assertDontSee('Usuario Outra Unico');
        $this->actingAs($manager)
            ->get(route('users.edit', ['user' => $homeUser, 'tour' => NexusTutorials::USERS]))
            ->assertOk()
            ->assertSee('Como usar esta tela');
        $this->actingAs($manager)->get(route('users.edit', $foreignUser))->assertForbidden();

        $this->assertContains(NexusTutorials::ACCESS_REQUESTS, array_column(NexusTutorials::forUser($super), 'id'));
        $this->assertContains(NexusTutorials::USERS, array_column(NexusTutorials::forUser($super), 'id'));
        $this->actingAs($super)->get(route('access.requests.index', ['tour' => NexusTutorials::ACCESS_REQUESTS]))->assertOk();
        $this->actingAs($super)->get(route('users.index', ['tour' => NexusTutorials::USERS]))->assertOk();

        $this->assertContains(NexusTutorials::ACCESS_REQUESTS, array_column(NexusTutorials::forUser($foreignApprover), 'id'));
        $this->actingAs($foreignApprover)
            ->get(route('access.requests.index', ['tour' => NexusTutorials::ACCESS_REQUESTS]))
            ->assertOk();
        Livewire::actingAs($foreignApprover)
            ->test(AccessRequestList::class)
            ->assertSee('Pedido Outra Unico')
            ->assertDontSee('Pedido Casa Unico');

        $this->assertContains(NexusTutorials::USERS, array_column(NexusTutorials::forUser($foreignManager), 'id'));
        $this->actingAs($foreignManager)
            ->get(route('users.index', ['tour' => NexusTutorials::USERS]))
            ->assertOk()
            ->assertSee('Usuario Outra Unico')
            ->assertDontSee('Usuario Casa Unico');
    }

    public function test_each_tutorial_follows_the_screen_the_user_can_open(): void
    {
        $palette = [
            NexusTutorials::AGENDA => 'agenda-tutorial',
            NexusTutorials::EVENT_CREATE => 'event-demo',
            NexusTutorials::EVENT_BULK_EDIT => 'bulk-edit-tutorial',
            NexusTutorials::EVENT_BULK_DELETE => 'bulk-delete-tutorial',
            NexusTutorials::EVENT_IMPORT => 'import-tutorial',
            NexusTutorials::RESERVATIONS => 'reservations-tutorial',
            NexusTutorials::ACCESS_REQUESTS => 'access-tutorial',
            NexusTutorials::APPROVALS => 'approvals-tutorial',
            NexusTutorials::BAPTISM_LIST => 'baptism-tutorial',
            NexusTutorials::AGENDA_REPORT => 'agenda-report-tutorial',
            NexusTutorials::MARKINGS => 'markings-tutorial',
            NexusTutorials::SECRETARIA_BULLETIN => 'bulletin-tutorial',
            NexusTutorials::WHATSAPP_GROUPS => 'whatsapp-groups-tutorial',
            NexusTutorials::USERS => 'users-tutorial',
        ];
        $access = [
            NexusTutorials::AGENDA => ['visualizar_evento'],
            NexusTutorials::EVENT_CREATE => ['criar_evento'],
            NexusTutorials::EVENT_BULK_EDIT => ['editar_evento'],
            NexusTutorials::EVENT_BULK_DELETE => ['excluir_evento'],
            NexusTutorials::EVENT_IMPORT => ['importar_eventos', 'criar_evento'],
            NexusTutorials::RESERVATIONS => ['aprovar_reserva_sala'],
            NexusTutorials::ACCESS_REQUESTS => ['aprovar_acesso'],
            NexusTutorials::APPROVALS => ['aprovar_evento'],
            NexusTutorials::BAPTISM_LIST => ['visualizar_relatorios'],
            NexusTutorials::AGENDA_REPORT => ['visualizar_relatorios'],
            NexusTutorials::MARKINGS => ['visualizar_relatorios'],
            NexusTutorials::SECRETARIA_BULLETIN => ['visualizar_relatorios'],
            NexusTutorials::WHATSAPP_GROUPS => ['editar_evento'],
            NexusTutorials::USERS => ['gerenciar_usuarios'],
        ];
        $titles = [
            NexusTutorials::PANEL => 'Tour pelo painel',
            NexusTutorials::AGENDA => 'Tutorial: usar a agenda',
            NexusTutorials::EVENT_CREATE => 'Demonstração: cadastrar um evento',
            NexusTutorials::EVENT_BULK_EDIT => 'Tutorial: editar eventos em lote',
            NexusTutorials::EVENT_BULK_DELETE => 'Tutorial: excluir eventos em lote',
            NexusTutorials::EVENT_IMPORT => 'Tutorial: importar eventos',
            NexusTutorials::RESERVATIONS => 'Tutorial: reservas de salas',
            NexusTutorials::ACCESS_REQUESTS => 'Tutorial: pedidos de acesso',
            NexusTutorials::APPROVALS => 'Tutorial: fila de aprovações',
            NexusTutorials::BAPTISM_LIST => 'Tutorial: Lista de Batismos e Diversos',
            NexusTutorials::AGENDA_REPORT => 'Tutorial: relatório da agenda',
            NexusTutorials::MARKINGS => 'Tutorial: relatório de marcações',
            NexusTutorials::SECRETARIA_BULLETIN => 'Tutorial: avisos do boletim',
            NexusTutorials::WHATSAPP_GROUPS => 'Tutorial: grupos WhatsApp',
            NexusTutorials::USERS => 'Tutorial: usuários e acessos',
        ];

        $outsider = $this->userWith([]);
        $this->assertSame([NexusTutorials::PANEL], array_column(NexusTutorials::forUser($outsider), 'id'));
        $this->actingAs($outsider)->get(route('dashboard', ['tour' => NexusTutorials::PANEL]))->assertOk();

        foreach ($this->tutorialHrefs() as $id => $href) {
            $this->assertNotContains($id, array_column(NexusTutorials::forUser($outsider), 'id'), $id);
            $this->assertNull(collect(NexusShellCommands::forUser($outsider))->firstWhere('id', $palette[$id]), $palette[$id]);
            $this->actingAs($outsider)->get($href)->assertForbidden();

            $holder = $this->userWith($access[$id]);
            $this->assertContains($id, array_column(NexusTutorials::forUser($holder), 'id'), $id);
            $this->assertTrue(NexusTutorials::canOpen($id, $holder), $id);
            $this->assertNotNull(collect(NexusShellCommands::forUser($holder))->firstWhere('id', $palette[$id]), $palette[$id]);
            $this->actingAs($holder)->get($href)->assertOk();

            Livewire::actingAs($holder)
                ->test(WelcomeTour::class)
                ->assertSee($titles[$id]);
            Livewire::actingAs($outsider)
                ->test(WelcomeTour::class)
                ->assertDontSee($titles[$id]);
        }

        $cancelOnly = $this->userWith(['cancelar_reserva_sala']);
        $this->assertContains(NexusTutorials::RESERVATIONS, array_column(NexusTutorials::forUser($cancelOnly), 'id'));
        $this->actingAs($cancelOnly)->get(route('infrastructure.room-reservations.index', ['tour' => NexusTutorials::RESERVATIONS]))->assertOk();

        $bulletinEditor = $this->userWith(['editar_evento']);
        $this->assertContains(NexusTutorials::SECRETARIA_BULLETIN, array_column(NexusTutorials::forUser($bulletinEditor), 'id'));
        $this->actingAs($bulletinEditor)->get(route('secretaria.notices', ['tour' => NexusTutorials::SECRETARIA_BULLETIN]))->assertOk();

        $whatsappMaintainer = $this->userWith(['gerenciar_avisos']);
        $this->assertContains(NexusTutorials::WHATSAPP_GROUPS, array_column(NexusTutorials::forUser($whatsappMaintainer), 'id'));
        $this->actingAs($whatsappMaintainer)->get(route('secretaria.whatsapp-groups', ['tour' => NexusTutorials::WHATSAPP_GROUPS]))->assertOk();

        $reportViewer = $this->userWith(['visualizar_relatorios']);
        $this->actingAs($reportViewer)
            ->get(route('secretaria.baptism-list', ['tour' => NexusTutorials::BAPTISM_LIST]))
            ->assertOk()
            ->assertSee('Como usar esta tela')
            ->assertDontSeeHtml('data-tour="baptism-generate"')
            ->assertDontSeeHtml('data-tour="baptism-new-revision"')
            ->assertDontSeeHtml('data-tour="baptism-section-period"')
            ->assertDontSeeHtml('data-tour="baptism-item-toggle"');
        $this->actingAs($reportViewer)
            ->get(route('secretaria.markings', ['tour' => NexusTutorials::MARKINGS]))
            ->assertOk()
            ->assertSee('Como usar esta tela')
            ->assertDontSeeHtml('data-tour="markings-register"');
        $this->assertNotContains(NexusTutorials::WHATSAPP_GROUPS, array_column(NexusTutorials::forUser($reportViewer), 'id'));
        $this->actingAs($reportViewer)->get(route('secretaria.whatsapp-groups', ['tour' => NexusTutorials::WHATSAPP_GROUPS]))->assertForbidden();
    }

    public function test_permitted_user_can_open_each_tutorial_href(): void
    {
        $user = $this->userWith($this->allTutorialPermissions());

        foreach (NexusTutorials::forUser($user) as $tutorial) {
            if (! $tutorial['href']) {
                continue;
            }

            $this->actingAs($user)
                ->get($tutorial['href'])
                ->assertOk();
        }
    }

    /**
     * @return array<string, string>
     */
    private function tutorialHrefs(): array
    {
        return [
            NexusTutorials::AGENDA => route('agenda.events.index', ['tour' => NexusTutorials::AGENDA]),
            NexusTutorials::EVENT_CREATE => route('agenda.events.create', ['tour' => NexusTutorials::EVENT_CREATE]),
            NexusTutorials::EVENT_BULK_EDIT => route('agenda.events.bulk-edit', ['tour' => NexusTutorials::EVENT_BULK_EDIT]),
            NexusTutorials::EVENT_BULK_DELETE => route('agenda.events.bulk-delete', ['tour' => NexusTutorials::EVENT_BULK_DELETE]),
            NexusTutorials::EVENT_IMPORT => route('agenda.imports.create', ['tour' => NexusTutorials::EVENT_IMPORT]),
            NexusTutorials::RESERVATIONS => route('infrastructure.room-reservations.index', ['tour' => NexusTutorials::RESERVATIONS]),
            NexusTutorials::ACCESS_REQUESTS => route('access.requests.index', ['tour' => NexusTutorials::ACCESS_REQUESTS]),
            NexusTutorials::APPROVALS => route('agenda.approvals.index', ['tour' => NexusTutorials::APPROVALS]),
            NexusTutorials::BAPTISM_LIST => route('secretaria.baptism-list', ['tour' => NexusTutorials::BAPTISM_LIST]),
            NexusTutorials::AGENDA_REPORT => route('secretaria.agenda-report', ['tour' => NexusTutorials::AGENDA_REPORT]),
            NexusTutorials::MARKINGS => route('secretaria.markings', ['tour' => NexusTutorials::MARKINGS]),
            NexusTutorials::SECRETARIA_BULLETIN => route('secretaria.notices', ['tour' => NexusTutorials::SECRETARIA_BULLETIN]),
            NexusTutorials::WHATSAPP_GROUPS => route('secretaria.whatsapp-groups', ['tour' => NexusTutorials::WHATSAPP_GROUPS]),
            NexusTutorials::USERS => route('users.index', ['tour' => NexusTutorials::USERS]),
        ];
    }

    /**
     * @param  list<string>  $permissions
     */
    private function userWith(array $permissions): User
    {
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $user = User::factory()->create(['regional_id' => $this->home->id]);
        if ($permissions !== []) {
            $user->givePermissionTo($permissions);
        }

        return $user;
    }

    /**
     * @return list<string>
     */
    private function allTutorialPermissions(): array
    {
        return [
            'visualizar_evento',
            'criar_evento',
            'editar_evento',
            'excluir_evento',
            'importar_eventos',
            'criar_reserva_sala',
            'aprovar_acesso',
            'aprovar_evento',
            'visualizar_relatorios',
            'gerenciar_avisos',
            'gerenciar_usuarios',
        ];
    }
}
