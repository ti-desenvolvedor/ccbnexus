<?php

namespace App\Console\Commands;

use App\Models\ImportBatch;
use App\Services\Imports\ImportBatchService;
use Illuminate\Console\Command;

class PruneImportFilesCommand extends Command
{
    protected $signature = 'nexus:imports-prune';

    protected $description = 'Apaga planilhas de importação antigas (o histórico e o log das linhas ficam).';

    public function handle(ImportBatchService $service): int
    {
        $days = max(1, (int) config('nexus.imports.retention_days', 30));
        $count = 0;

        ImportBatch::query()
            ->where('stored_path', '!=', '')
            ->where('created_at', '<', now()->subDays($days))
            ->whereNotIn('status', [ImportBatch::STATUS_PARSING, ImportBatch::STATUS_APPLYING])
            ->chunkById(100, function ($batches) use ($service, &$count) {
                foreach ($batches as $batch) {
                    $service->deleteFile($batch);
                    $batch->forceFill(['stored_path' => ''])->saveQuietly();
                    $count++;
                }
            });

        $this->info("Planilhas apagadas: {$count}.");

        return self::SUCCESS;
    }
}
