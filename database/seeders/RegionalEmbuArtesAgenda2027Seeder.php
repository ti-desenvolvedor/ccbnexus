<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsEmbuAgendaSeries;
use Illuminate\Database\Seeder;

class RegionalEmbuArtesAgenda2027Seeder extends Seeder
{
    use SeedsEmbuAgendaSeries;

    public function run(): void
    {
        $regional = $this->seedEmbuRegional();

        // Séries 2026 (incluindo Santa Ceia) param em 31/12/2026.
        // Santa Ceia 2027 só entra quando chegar a planilha própria.
        $this->closeAgendaYear($regional, 2026, '2026-12-31');

        $rows = require database_path('seeders/data/agenda_embu_artes_2027.php');
        $this->seedAgendaYear($regional, $rows, 2027, '2027-12-31');
    }
}
