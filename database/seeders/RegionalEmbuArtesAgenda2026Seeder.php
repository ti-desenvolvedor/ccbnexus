<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsEmbuAgendaSeries;
use Illuminate\Database\Seeder;

class RegionalEmbuArtesAgenda2026Seeder extends Seeder
{
    use SeedsEmbuAgendaSeries;

    public function run(): void
    {
        $regional = $this->seedEmbuRegional();
        $rows = require database_path('seeders/data/agenda_embu_artes_2026.php');

        // Vigência 2026. A agenda 2027 entra noutro seed, com excel_key próprios.
        // Santa Ceia 2027 fica para a planilha própria: não repetir a regra de 2026.
        $this->seedAgendaYear($regional, $rows, 2026, '2026-12-31');
    }
}
