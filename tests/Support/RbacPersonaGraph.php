<?php

namespace Tests\Support;

use App\Models\Administration;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Grafo multi-user para testes RBAC / ScopeLeak.
 */
final class RbacPersonaGraph
{
    public function __construct(
        public readonly Regional $embu,
        public readonly Regional $otherRegional,
        public readonly Administration $itapecerica,
        public readonly Administration $otherAdmin,
        public readonly User $superAdmin,
        public readonly User $administradorRegional,
        public readonly User $secretariaRegional,
        public readonly User $secretariaItap,
        public readonly User $secretariaVizinha,
        public readonly User $aprovadorRegional,
        public readonly User $aprovadorBatismo,
        public readonly User $aprovadorCeia,
        public readonly User $administracaoItap,
        public readonly User $administracaoVizinha,
        public readonly User $visualizadorEmbu,
        public readonly User $visualizadorOutra,
        public readonly User $facilitadorEmbu,
        public readonly User $moderadorEmbu,
        public readonly User $viewerRelatoriosOnly,
        public readonly User $semContexto,
        public readonly ?EventType $batismo,
        public readonly ?EventType $santaCeia,
        public readonly ?EventType $ensaioRegional,
        public readonly ?EventType $reuniao,
        public readonly ?EventType $treinamento,
        public readonly ?Event $embuBaptism,
        public readonly ?Event $embuCeia,
        public readonly ?Event $itapMeeting,
        public readonly ?Event $otherAdminMeeting,
    ) {}

    /**
     * @return Collection<int, User>
     */
    public function allUsers(): Collection
    {
        return collect([
            $this->superAdmin,
            $this->administradorRegional,
            $this->secretariaRegional,
            $this->secretariaItap,
            $this->secretariaVizinha,
            $this->aprovadorRegional,
            $this->aprovadorBatismo,
            $this->aprovadorCeia,
            $this->administracaoItap,
            $this->administracaoVizinha,
            $this->visualizadorEmbu,
            $this->visualizadorOutra,
            $this->facilitadorEmbu,
            $this->moderadorEmbu,
            $this->viewerRelatoriosOnly,
            $this->semContexto,
        ]);
    }
}
