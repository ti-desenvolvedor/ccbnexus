<?php

namespace Tests\Feature\Security;

use Database\Seeders\CcbReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesRbacPersonas;
use Tests\TestCase;

class RbacPersonaSmokeTest extends TestCase
{
    use CreatesRbacPersonas;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRbacPermissions();
        $this->seed(CcbReferenceDataSeeder::class);
    }

    public function test_persona_catalog_builds_all_profiles_and_isolates_other_regional(): void
    {
        $g = $this->makeRbacPersonaGraph(withEvents: true, withAssignments: true);

        $this->assertGreaterThanOrEqual(16, $g->allUsers()->count());
        $this->assertNotNull($g->embuBaptism);
        $this->assertNotNull($g->itapMeeting);
        $this->assertSame($g->itapecerica->id, $g->itapMeeting->administration_id);
        $this->assertNull($g->embuBaptism->administration_id);

        $this->assertTrue($g->secretariaRegional->can('view', $g->embuBaptism));
        $this->assertFalse($g->visualizadorOutra->can('view', $g->embuBaptism));
        $this->assertFalse($g->visualizadorOutra->can('view', $g->itapMeeting));

        $this->assertTrue($g->secretariaItap->can('view', $g->itapMeeting));
        $this->assertFalse($g->secretariaItap->can('view', $g->otherAdminMeeting));
        $this->assertFalse($g->secretariaItap->can('view', $g->embuBaptism));

        $this->assertTrue($g->aprovadorBatismo->can('approve', $g->embuBaptism));
        if ($g->embuCeia) {
            $this->assertFalse($g->aprovadorBatismo->can('approve', $g->embuCeia));
            $this->assertTrue($g->aprovadorCeia->can('approve', $g->embuCeia));
        }

        $this->assertFalse($g->secretariaItap->canAccessAdministration($g->otherAdmin));
        $this->assertTrue($g->secretariaItap->canAccessAdministration($g->itapecerica));
        $this->assertFalse($g->secretariaRegional->canAccessAdministration($g->itapecerica));
    }

    public function test_treinamento_and_reuniao_allow_administration_scope_in_meta(): void
    {
        $reuniao = \App\Models\EventType::query()->where('slug', 'reuniao')->first();
        $treino = \App\Models\EventType::query()->where('slug', 'treinamento')->first();
        $batismo = \App\Models\EventType::query()->where('slug', 'batismo')->first();

        $this->assertNotNull($reuniao);
        $this->assertNotNull($treino);
        $this->assertNotNull($batismo);
        $this->assertTrue($reuniao->allowsAdministrationScope());
        $this->assertTrue($treino->allowsAdministrationScope());
        $this->assertFalse($batismo->allowsAdministrationScope());
    }
}
