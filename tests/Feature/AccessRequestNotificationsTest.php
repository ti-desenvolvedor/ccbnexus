<?php

namespace Tests\Feature;

use App\Models\AccessRequest;
use App\Models\User;
use Database\Seeders\CcbReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesRbacPersonas;
use Tests\TestCase;

class AccessRequestNotificationsTest extends TestCase
{
    use CreatesRbacPersonas;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRbacPermissions();
        $this->seed(CcbReferenceDataSeeder::class);
    }

    public function test_approver_sees_pending_access_request_of_own_regional_in_bell(): void
    {
        $graph = $this->makeRbacPersonaGraph(withEvents: false, withAssignments: false);
        $approver = $graph->secretariaRegional;
        $this->assertTrue($approver->can('aprovar_acesso'));

        $this->pending('Maria Pedido Embu', 'maria-embu@example.com', $graph->embu->id);

        $html = $this->actingAs($approver)->get(route('dashboard'))->assertOk()->getContent();

        $menu = $this->notificationsMenu($html);
        $this->assertStringContainsString('Maria Pedido Embu', $menu);
        $this->assertStringContainsString('data-notifications-count>1<', $menu);
        $this->assertStringContainsString(route('access.requests.index'), $menu);
    }

    public function test_bell_does_not_leak_pending_requests_from_other_regional(): void
    {
        $graph = $this->makeRbacPersonaGraph(withEvents: false, withAssignments: false);

        $this->pending('Pedido Outra Regional', 'outra@example.com', $graph->otherRegional->id);

        $html = $this->actingAs($graph->secretariaRegional)->get(route('dashboard'))->assertOk()->getContent();

        $menu = $this->notificationsMenu($html);
        $this->assertStringNotContainsString('Pedido Outra Regional', $menu);
        $this->assertStringNotContainsString('data-notifications-count', $menu);
        $this->assertStringContainsString(e(__('Nenhum aviso por enquanto.')), $menu);
    }

    public function test_user_without_access_approval_permission_gets_no_access_notifications(): void
    {
        $graph = $this->makeRbacPersonaGraph(withEvents: false, withAssignments: false);
        $this->pending('Pedido Invisivel', 'invisivel@example.com', $graph->embu->id);

        $user = User::factory()->create(['regional_id' => $graph->embu->id]);
        $user->givePermissionTo('visualizar_evento');
        $this->assertFalse($user->can('aprovar_acesso'));

        $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();

        $menu = $this->notificationsMenu($html);
        $this->assertStringNotContainsString('Pedido Invisivel', $menu);
        $this->assertStringNotContainsString('data-notifications-count', $menu);
    }

    public function test_decided_requests_leave_the_bell(): void
    {
        $graph = $this->makeRbacPersonaGraph(withEvents: false, withAssignments: false);
        $request = $this->pending('Pedido Decidido', 'decidido@example.com', $graph->embu->id);
        $request->update(['status' => 'approved']);

        $html = $this->actingAs($graph->secretariaRegional)->get(route('dashboard'))->assertOk()->getContent();

        $menu = $this->notificationsMenu($html);
        $this->assertStringNotContainsString('Pedido Decidido', $menu);
        $this->assertStringNotContainsString('data-notifications-count', $menu);
    }

    private function pending(string $name, string $email, int $regionalId): AccessRequest
    {
        return AccessRequest::query()->create([
            'name' => $name,
            'email' => $email,
            'status' => 'pending',
            'regional_id' => $regionalId,
        ]);
    }

    private function notificationsMenu(string $html): string
    {
        $start = strpos($html, 'data-notifications-menu');
        $this->assertNotFalse($start, 'Sino de notificações não encontrado no topo.');

        return substr($html, $start, 6000);
    }
}
