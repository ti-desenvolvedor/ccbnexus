<?php

namespace App\Console\Commands;

use App\Services\Maintenance\StoragePruner;
use Illuminate\Console\Command;

class PruneStorageCommand extends Command
{
    protected $signature = 'nexus:storage-prune {--dry-run : Só mostra o que seria apagado}';

    protected $description = 'Apaga arquivos temporários, cache vencido, sessões expiradas e logs antigos do storage.';

    public function handle(StoragePruner $pruner): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $report = $pruner->prune($dryRun);

        $this->table(
            ['Área', 'Arquivos', 'KB'],
            collect($report)->map(fn (array $r, string $area) => [$area, $r['files'], number_format($r['bytes'] / 1024, 0, ',', '.')])->values()->all()
        );

        $files = array_sum(array_column($report, 'files'));
        $kb = number_format(array_sum(array_column($report, 'bytes')) / 1024, 0, ',', '.');
        $this->info($dryRun ? "Seriam apagados {$files} arquivos ({$kb} KB)." : "Apagados {$files} arquivos ({$kb} KB).");

        return self::SUCCESS;
    }
}
