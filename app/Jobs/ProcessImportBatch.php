<?php

namespace App\Jobs;

use App\Models\ImportBatch;
use App\Services\Imports\ImportBatchService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessImportBatch implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public int $uniqueFor = 120;

    public function __construct(public int $batchId) {}

    public function uniqueId(): string
    {
        return 'import-batch-'.$this->batchId;
    }

    public function handle(ImportBatchService $service): void
    {
        $batch = ImportBatch::query()->find($this->batchId);
        if (! $batch) {
            return;
        }

        $deadline = microtime(true) + 60;
        while ($batch->isProcessing() && microtime(true) < $deadline) {
            $batch = $service->advance($batch, 10.0);
            if ($batch->locked_until !== null && $batch->isProcessing()) {
                sleep(1);
            }
        }

        if ($batch->isProcessing()) {
            self::dispatch($this->batchId)
                ->onConnection($this->connection)
                ->onQueue($this->queue);
        }
    }
}
