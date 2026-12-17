<?php

namespace Tests\Feature;

use App\Models\Administration;
use App\Models\Regional;
use App\Services\OrganizationalLocationService;
use Database\Seeders\EmbuGuacuJuquitibaAdministrationsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmbuGuacuJuquitibaAdministrationsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_both_administrations_in_embu_regional_idempotently(): void
    {
        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra', 'is_active' => true]);

        $this->seed(EmbuGuacuJuquitibaAdministrationsSeeder::class);
        $this->seed(EmbuGuacuJuquitibaAdministrationsSeeder::class);

        $embu = Regional::query()->where('slug', 'embu-das-artes')->firstOrFail();
        $names = Administration::query()->where('regional_id', $embu->id)->orderBy('name')->pluck('name')->all();

        $this->assertSame(['Administração Embu-Guaçu', 'Administração Juquitiba'], $names);
        $this->assertSame(0, Administration::query()->where('regional_id', $other->id)->count());

        $locations = app(OrganizationalLocationService::class);
        foreach (Administration::query()->where('regional_id', $embu->id)->get() as $administration) {
            $this->assertNotNull($administration->location_id);
            $this->assertContains($administration->location_id, $locations->selectableIdsForAdministration($administration->id));
            $this->assertNotContains($administration->location_id, $locations->selectableIdsForRegional($other->id));
        }
    }
}
