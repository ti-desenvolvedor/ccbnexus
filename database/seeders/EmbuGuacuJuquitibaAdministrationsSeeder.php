<?php

namespace Database\Seeders;

use App\Models\Administration;
use App\Models\Location;
use App\Models\Regional;
use Illuminate\Database\Seeder;

class EmbuGuacuJuquitibaAdministrationsSeeder extends Seeder
{
    /**
     * Administrações Embu-Guaçu e Juquitiba, vinculadas à Regional Embu das Artes.
     */
    public function run(): void
    {
        $regional = Regional::query()->firstOrCreate(
            ['slug' => 'embu-das-artes'],
            ['name' => 'Regional Embu das Artes', 'is_active' => true],
        );

        $administrations = [
            ['slug' => 'adm-embu-guacu', 'name' => 'Administração Embu-Guaçu', 'city' => 'Embu-Guaçu'],
            ['slug' => 'adm-juquitiba', 'name' => 'Administração Juquitiba', 'city' => 'Juquitiba'],
        ];

        foreach ($administrations as $def) {
            $location = Location::query()->updateOrCreate(
                ['name' => $def['city'].' — referência municipal'],
                [
                    'line1' => null,
                    'city' => $def['city'],
                    'state' => 'SP',
                    'country' => 'BR',
                ],
            );

            $administration = Administration::query()->updateOrCreate(
                ['regional_id' => $regional->id, 'slug' => $def['slug']],
                [
                    'name' => $def['name'],
                    'location_id' => $location->id,
                    'is_active' => true,
                ],
            );

            $location->update(['administration_id' => $administration->id, 'regional_id' => null]);
        }
    }
}
