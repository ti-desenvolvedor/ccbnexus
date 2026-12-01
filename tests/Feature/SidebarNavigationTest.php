<?php

namespace Tests\Feature;

use App\Models\AccessRequest;
use App\Models\User;
use App\Services\Dashboard\OfficeOverview;
use App\Services\OrganizationalContextService;
use Database\Seeders\CcbReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Support\CreatesRbacPersonas;
use Tests\TestCase;

class SidebarNavigationTest extends TestCase
{
    use CreatesRbacPersonas;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRbacPermissions();
        $this->seed(CcbReferenceDataSeeder::class);
    }

    public function test_sidebar_shows_canonical_sections_for_facilitator_capable_user(): void
    {
        $graph = $this->makeRbacPersonaGraph(withEvents: false, withAssignments: false);
        $user = $graph->secretariaRegional;
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee(__('Navegação principal'), false);
        $response->assertSee(__('Painel'));
        $response->assertSee(__('Facilitador'));
        $response->assertSee(__('Organização'));
        $response->assertSee(__('Operação'));
        $response->assertSee(__('Agenda'));
        $response->assertSee(__('Secretaria'));
        $response->assertDontSee('sidebar-kicker', false);
        $response->assertSee(__('Reservas pendentes'));
        $response->assertSee(__('Pedidos de acesso'));
        $response->assertSee(__('Novo evento'));
        $response->assertSee(__('Calendário de salas'));
        $response->assertSee(__('Notificações WhatsApp'));
        $response->assertDontSee('>'.e(__('WhatsApp')).'<');
    }

    public function test_facilitator_sidebar_does_not_repeat_access_under_organization(): void
    {
        $graph = $this->makeRbacPersonaGraph(withEvents: false, withAssignments: false);
        $user = $graph->secretariaRegional;
        $this->actingAs($user);

        $html = $this->get(route('dashboard'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '>'.e(__('Pedidos de acesso')).'<'));
    }

    public function test_catalog_axes_live_under_public_catalog_and_legacy_audiences_are_gone(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo([
            'visualizar_evento',
            'gerenciar_avisos',
        ]);
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee(__('Catálogo público'));
        $response->assertSee(__('Eixo serviços'));
        $response->assertSee(__('Eixo ministério'));
        $response->assertSee(__('Eixo música'));
        $response->assertDontSee(__('Audiências (legado)'));
        $response->assertDontSee('/agenda/audiences');

        $this->assertFalse(Route::has('agenda.audiences.index'));
        $this->get('/agenda/audiences')->assertNotFound();
    }

    public function test_secretaria_groups_reports_bulletin_and_channels(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo([
            'visualizar_relatorios',
            'editar_evento',
            'gerenciar_avisos',
        ]);
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee(__('Relatórios'));
        $response->assertSee(__('Boletim'));
        $response->assertSee(__('Canais'));
        $response->assertSee(__('Lista de Batismos e Diversos'));
        $response->assertSee(__('Avisos do boletim'));
        $response->assertSee(__('Grupos WhatsApp'));
    }

    public function test_pending_queue_counts_respect_active_regional_context(): void
    {
        $graph = $this->makeRbacPersonaGraph(withEvents: false, withAssignments: false);
        $user = $graph->secretariaRegional;
        $embu = $graph->embu;
        $other = $graph->otherRegional;

        AccessRequest::query()->create([
            'name' => 'Pedido Embu',
            'email' => 'embu-pending@example.com',
            'status' => 'pending',
            'regional_id' => $embu->id,
        ]);
        AccessRequest::query()->create([
            'name' => 'Pedido Outra',
            'email' => 'outra-pending@example.com',
            'status' => 'pending',
            'regional_id' => $other->id,
        ]);

        $this->actingAs($user);
        app(OrganizationalContextService::class)->setActive($embu->id, null, null);

        $counts = app(OfficeOverview::class)->pendingQueueCounts($user);

        $this->assertSame(1, $counts['access']);
        $this->assertSame(0, $counts['approvals']);
        $this->assertIsInt($counts['reservations']);
        $this->assertSame(
            $counts['access'] + $counts['approvals'] + $counts['reservations'],
            $counts['total']
        );
    }

    public function test_user_without_facilitator_caps_does_not_see_facilitator_section(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('visualizar_evento');
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
        $response->assertDontSee('data-sidebar-section="facilitator"', false);
        $response->assertSee(__('Agenda'));
    }
}
