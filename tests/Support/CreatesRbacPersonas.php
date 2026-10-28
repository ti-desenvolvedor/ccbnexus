<?php

namespace Tests\Support;

use App\Models\Administration;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\ScopedRoleAssignment;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

trait CreatesRbacPersonas
{
    protected function seedRbacPermissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function makeRbacPersonaGraph(bool $withEvents = true, bool $withAssignments = true): RbacPersonaGraph
    {
        $suffix = Str::lower(Str::random(6));

        $embu = Regional::query()->create([
            'name' => 'Regional Embu Test '.$suffix,
            'slug' => 'embu-rbac-'.$suffix,
            'is_active' => true,
        ]);
        $otherRegional = Regional::query()->create([
            'name' => 'Regional Outra Test '.$suffix,
            'slug' => 'outra-rbac-'.$suffix,
            'is_active' => true,
        ]);

        $itapecerica = Administration::query()->create([
            'regional_id' => $embu->id,
            'name' => 'Administração Itapecerica '.$suffix,
            'slug' => 'itap-rbac-'.$suffix,
            'is_active' => true,
        ]);
        $otherAdmin = Administration::query()->create([
            'regional_id' => $embu->id,
            'name' => 'Administração Vizinha '.$suffix,
            'slug' => 'vizinha-rbac-'.$suffix,
            'is_active' => true,
        ]);

        $batismo = EventType::query()->where('slug', 'batismo')->first();
        $santaCeia = EventType::query()->where('slug', 'santa-ceia')->first();
        $ensaioRegional = EventType::query()->where('slug', 'ensaio-regional')->first();
        $reuniao = EventType::query()->where('slug', 'reuniao')->first();
        $treinamento = EventType::query()->where('slug', 'treinamento')->first();

        $typeIdsAll = collect([$batismo, $santaCeia, $ensaioRegional, $reuniao, $treinamento])
            ->filter()
            ->pluck('id')
            ->all();
        $typeIdsReuniaoTreino = collect([$reuniao, $treinamento])->filter()->pluck('id')->all();
        $typeIdsBatismo = $batismo ? [$batismo->id] : [];
        $typeIdsCeia = $santaCeia ? [$santaCeia->id] : [];

        $superAdmin = User::factory()->create([
            'regional_id' => null,
            'administration_id' => null,
            'is_super_admin' => true,
        ]);

        $administradorRegional = $this->rbacPersona(
            role: 'Administrador',
            regional: $embu,
            withAssignment: $withAssignments,
            eventTypeIds: [],
        );
        $secretariaRegional = $this->rbacPersona(
            role: 'Secretaria',
            regional: $embu,
            withAssignment: $withAssignments,
            eventTypeIds: [],
        );
        $secretariaItap = $this->rbacPersona(
            role: 'Secretaria',
            regional: $embu,
            administration: $itapecerica,
            withAssignment: $withAssignments,
            eventTypeIds: $typeIdsReuniaoTreino,
        );
        $secretariaVizinha = $this->rbacPersona(
            role: 'Secretaria',
            regional: $embu,
            administration: $otherAdmin,
            withAssignment: $withAssignments,
            eventTypeIds: $typeIdsReuniaoTreino,
        );
        $aprovadorRegional = $this->rbacPersona(
            role: 'Aprovador',
            regional: $embu,
            withAssignment: $withAssignments,
            eventTypeIds: [],
        );
        $aprovadorBatismo = $this->rbacPersona(
            role: 'Aprovador',
            regional: $embu,
            withAssignment: $withAssignments,
            eventTypeIds: $typeIdsBatismo,
        );
        $aprovadorCeia = $this->rbacPersona(
            role: 'Aprovador',
            regional: $embu,
            withAssignment: $withAssignments,
            eventTypeIds: $typeIdsCeia,
        );
        $administracaoItap = $this->rbacPersona(
            role: 'Administração',
            regional: $embu,
            administration: $itapecerica,
            withAssignment: $withAssignments,
            eventTypeIds: $typeIdsReuniaoTreino,
        );
        $administracaoVizinha = $this->rbacPersona(
            role: 'Administração',
            regional: $embu,
            administration: $otherAdmin,
            withAssignment: $withAssignments,
            eventTypeIds: $typeIdsReuniaoTreino,
        );
        $visualizadorEmbu = $this->rbacPersona(
            role: 'Visualizador',
            regional: $embu,
            withAssignment: $withAssignments,
            eventTypeIds: [],
        );
        $visualizadorOutra = $this->rbacPersona(
            role: 'Visualizador',
            regional: $otherRegional,
            withAssignment: $withAssignments,
            eventTypeIds: [],
        );
        $facilitadorEmbu = $this->rbacPersona(
            role: 'Facilitador',
            regional: $embu,
            withAssignment: $withAssignments,
            eventTypeIds: [],
        );
        $moderadorEmbu = $this->rbacPersona(
            role: 'Moderador',
            regional: $embu,
            withAssignment: $withAssignments,
            eventTypeIds: [],
        );

        $viewerRelatoriosOnly = User::factory()->create(['regional_id' => $embu->id]);
        $viewerRelatoriosOnly->givePermissionTo(['visualizar_relatorios']);
        if ($withAssignments) {
            $this->attachScopedAssignment($viewerRelatoriosOnly, $embu, null, null, []);
        }

        $semContexto = User::factory()->create([
            'regional_id' => null,
            'administration_id' => null,
            'is_super_admin' => true,
        ]);

        $embuBaptism = null;
        $embuCeia = null;
        $itapMeeting = null;
        $otherAdminMeeting = null;

        if ($withEvents && $batismo && $reuniao) {
            $embuBaptism = Event::query()->create([
                'regional_id' => $embu->id,
                'administration_id' => null,
                'event_type_id' => $batismo->id,
                'title' => 'Batismo Embu '.$suffix,
                'starts_at' => now()->addDays(10)->setTime(10, 0),
                'ends_at' => now()->addDays(10)->setTime(12, 0),
                'status' => 'published',
            ]);
            if ($santaCeia) {
                $embuCeia = Event::query()->create([
                    'regional_id' => $embu->id,
                    'administration_id' => null,
                    'event_type_id' => $santaCeia->id,
                    'title' => 'Santa Ceia Embu '.$suffix,
                    'starts_at' => now()->addDays(12)->setTime(10, 0),
                    'ends_at' => now()->addDays(12)->setTime(12, 0),
                    'status' => 'published',
                ]);
            }
            $itapMeeting = Event::query()->create([
                'regional_id' => $embu->id,
                'administration_id' => $itapecerica->id,
                'event_type_id' => $reuniao->id,
                'title' => 'Reunião Itapecerica '.$suffix,
                'starts_at' => now()->addDays(5)->setTime(19, 0),
                'ends_at' => now()->addDays(5)->setTime(21, 0),
                'status' => 'published',
            ]);
            $otherAdminMeeting = Event::query()->create([
                'regional_id' => $embu->id,
                'administration_id' => $otherAdmin->id,
                'event_type_id' => $reuniao->id,
                'title' => 'Reunião Vizinha '.$suffix,
                'starts_at' => now()->addDays(6)->setTime(19, 0),
                'ends_at' => now()->addDays(6)->setTime(21, 0),
                'status' => 'published',
            ]);
        }

        return new RbacPersonaGraph(
            embu: $embu,
            otherRegional: $otherRegional,
            itapecerica: $itapecerica,
            otherAdmin: $otherAdmin,
            superAdmin: $superAdmin,
            administradorRegional: $administradorRegional,
            secretariaRegional: $secretariaRegional,
            secretariaItap: $secretariaItap,
            secretariaVizinha: $secretariaVizinha,
            aprovadorRegional: $aprovadorRegional,
            aprovadorBatismo: $aprovadorBatismo,
            aprovadorCeia: $aprovadorCeia,
            administracaoItap: $administracaoItap,
            administracaoVizinha: $administracaoVizinha,
            visualizadorEmbu: $visualizadorEmbu,
            visualizadorOutra: $visualizadorOutra,
            facilitadorEmbu: $facilitadorEmbu,
            moderadorEmbu: $moderadorEmbu,
            viewerRelatoriosOnly: $viewerRelatoriosOnly,
            semContexto: $semContexto,
            batismo: $batismo,
            santaCeia: $santaCeia,
            ensaioRegional: $ensaioRegional,
            reuniao: $reuniao,
            treinamento: $treinamento,
            embuBaptism: $embuBaptism,
            embuCeia: $embuCeia,
            itapMeeting: $itapMeeting,
            otherAdminMeeting: $otherAdminMeeting,
        );
    }

    /**
     * @param  list<int>  $eventTypeIds  vazio = todos os tipos no âmbito
     */
    protected function rbacPersona(
        string $role,
        Regional $regional,
        ?Administration $administration = null,
        bool $withAssignment = true,
        array $eventTypeIds = [],
    ): User {
        $user = User::factory()->create([
            'regional_id' => $administration ? null : $regional->id,
            'administration_id' => $administration?->id,
        ]);
        $user->assignRole($role);

        if ($withAssignment) {
            $roleModel = Role::query()->where('name', $role)->where('guard_name', 'web')->first();
            $this->attachScopedAssignment(
                $user,
                $regional,
                $administration,
                $roleModel?->id,
                $eventTypeIds,
            );
        }

        return $user->fresh();
    }

    /**
     * @param  list<int>  $eventTypeIds
     */
    protected function attachScopedAssignment(
        User $user,
        Regional $regional,
        ?Administration $administration,
        ?int $roleId,
        array $eventTypeIds,
    ): ScopedRoleAssignment {
        $assignment = ScopedRoleAssignment::query()->create([
            'user_id' => $user->id,
            'role_id' => $roleId,
            'regional_id' => $regional->id,
            'administration_id' => $administration?->id,
        ]);
        if ($eventTypeIds !== []) {
            $assignment->eventTypes()->sync($eventTypeIds);
        }

        return $assignment;
    }
}
