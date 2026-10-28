<?php

namespace Tests\Feature\Security;

use App\Services\EventService;
use Database\Seeders\CcbReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesRbacPersonas;
use Tests\TestCase;

class ScopedAccessMatrixTest extends TestCase
{
    use CreatesRbacPersonas;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRbacPermissions();
        $this->seed(CcbReferenceDataSeeder::class);
    }

    public function test_matrix_view_update_approve_by_persona(): void
    {
        $g = $this->makeRbacPersonaGraph(withEvents: true, withAssignments: true);

        $this->assertTrue($g->secretariaRegional->can('view', $g->embuBaptism));
        $this->assertTrue($g->secretariaRegional->can('update', $g->embuBaptism));
        $this->assertFalse($g->secretariaRegional->can('view', $g->itapMeeting));

        $this->assertTrue($g->administracaoItap->can('view', $g->itapMeeting));
        $this->assertTrue($g->administracaoItap->can('update', $g->itapMeeting));
        $this->assertFalse($g->administracaoItap->can('view', $g->embuBaptism));
        $this->assertFalse($g->administracaoItap->can('view', $g->otherAdminMeeting));

        $this->assertFalse($g->visualizadorEmbu->can('update', $g->embuBaptism));
        $this->assertFalse($g->visualizadorEmbu->can('approve', $g->embuBaptism));
        $this->assertTrue($g->visualizadorEmbu->can('view', $g->embuBaptism));

        $this->assertTrue($g->aprovadorRegional->can('approve', $g->embuBaptism));
        $this->assertFalse($g->facilitadorEmbu->can('approve', $g->embuBaptism));
    }

    public function test_event_service_rejects_baptism_with_administration(): void
    {
        $g = $this->makeRbacPersonaGraph(withEvents: false, withAssignments: true);
        $service = app(EventService::class);

        $this->expectException(ValidationException::class);
        $service->store([
            'regional_id' => $g->embu->id,
            'administration_id' => $g->itapecerica->id,
            'event_type_id' => $g->batismo->id,
            'title' => 'Batismo inválido',
            'starts_at' => now()->addDay()->toDateTimeString(),
            'ends_at' => now()->addDay()->addHour()->toDateTimeString(),
            'status' => 'draft',
        ], $g->secretariaRegional);
    }

    public function test_event_service_allows_meeting_with_administration(): void
    {
        $g = $this->makeRbacPersonaGraph(withEvents: false, withAssignments: true);
        $service = app(EventService::class);

        $event = $service->store([
            'regional_id' => $g->embu->id,
            'administration_id' => $g->itapecerica->id,
            'event_type_id' => $g->reuniao->id,
            'title' => 'Reunião Itap OK',
            'starts_at' => now()->addDay()->toDateTimeString(),
            'ends_at' => now()->addDay()->addHour()->toDateTimeString(),
            'status' => 'draft',
        ], $g->superAdmin);

        $this->assertSame($g->itapecerica->id, $event->administration_id);
        $this->assertTrue($g->administracaoItap->can('view', $event));
        $this->assertFalse($g->administracaoVizinha->can('view', $event));
    }

    public function test_assignment_ui_creates_second_row(): void
    {
        $g = $this->makeRbacPersonaGraph(withEvents: false, withAssignments: true);
        $this->actingAs($g->administradorRegional);

        \Livewire\Livewire::test(\App\Livewire\Users\ScopedAccessAssignmentManager::class, ['user' => $g->visualizadorEmbu])
            ->set('role_id', \Spatie\Permission\Models\Role::findByName('Visualizador')->id)
            ->set('regional_id', $g->embu->id)
            ->set('administration_id', $g->itapecerica->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertGreaterThanOrEqual(2, $g->visualizadorEmbu->scopedRoleAssignments()->count());
    }
}
