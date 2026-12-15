<?php

namespace App\Services\Imports;

use App\Models\ImportBatch;
use App\Models\ImportRow;
use App\Models\User;

/**
 * Contrato por tipo de importação (eventos hoje; contatos depois).
 */
interface ImportDefinition
{
    public function type(): string;

    /** Folha preferida no .xlsx. */
    public function sheetName(): string;

    /**
     * Normaliza, valida e detecta conflitos de um bloco de linhas.
     * Cada linha volta com data/display/errors/status/conflict preenchidos (sem gravar).
     *
     * @param  list<ImportRow>  $rows
     */
    public function evaluate(ImportBatch $batch, array $rows, User $user): void;

    /**
     * Aplica uma linha já decidida.
     *
     * @return array{action: string, event_id: ?int, before: ?array, after: ?array}
     */
    public function apply(ImportBatch $batch, ImportRow $row, User $user): array;
}
