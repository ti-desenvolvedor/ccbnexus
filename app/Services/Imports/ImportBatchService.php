<?php

namespace App\Services\Imports;

use App\Jobs\ProcessImportBatch;
use App\Models\ImportBatch;
use App\Models\ImportBatchStep;
use App\Models\ImportRow;
use App\Models\User;
use App\Services\ScopedAccessService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Facades\CauserResolver;
use Throwable;

class ImportBatchService
{
    private const LOCK_SECONDS = 45;

    public function __construct(
        protected ScopedAccessService $scopedAccess,
        protected SpreadsheetReader $reader,
        protected EventImportDefinition $events,
    ) {}

    public function definition(ImportBatch $batch): ImportDefinition
    {
        return match ($batch->type) {
            ImportBatch::TYPE_EVENTS => $this->events,
            default => throw new \InvalidArgumentException("Tipo de importação desconhecido: {$batch->type}"),
        };
    }

    public function createFromUpload(User $user, UploadedFile $file, ?int $regionalId, ?int $administrationId): ImportBatch
    {
        Gate::forUser($user)->authorize('create', ImportBatch::class);

        if (! $regionalId) {
            throw ValidationException::withMessages(['upload' => 'Selecione uma regional no topo antes de importar.']);
        }
        if (! $this->scopedAccess->canInScope($user, 'importar_eventos', $regionalId, $administrationId)) {
            abort(403);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (! in_array($extension, ['xlsx', 'csv'], true)) {
            throw ValidationException::withMessages(['upload' => 'Envie um arquivo .xlsx ou .csv.']);
        }

        $hash = hash_file('sha256', $file->getRealPath());
        $batch = ImportBatch::query()->create([
            'type' => ImportBatch::TYPE_EVENTS,
            'user_id' => $user->id,
            'regional_id' => $regionalId,
            'administration_id' => $administrationId,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'stored_path' => '',
            'file_hash' => $hash,
            'file_size' => (int) $file->getSize(),
            'status' => ImportBatch::STATUS_UPLOADED,
            'started_at' => now(),
        ]);

        $path = $file->storeAs('imports', $batch->uuid.'.'.$extension, 'local');
        $batch->update(['stored_path' => $path]);

        $this->step($batch, 'received', 'Arquivo recebido: '.$batch->original_name.' ('.$this->humanSize($batch->file_size).').', 'success');

        $previous = ImportBatch::query()
            ->where('regional_id', $regionalId)
            ->where('file_hash', $hash)
            ->whereKeyNot($batch->id)
            ->where('status', ImportBatch::STATUS_COMPLETED)
            ->with('user:id,name')
            ->latest('id')
            ->first();
        if ($previous) {
            $this->step(
                $batch,
                'duplicate_file',
                'Este mesmo arquivo já foi importado em '.$previous->created_at->format('d/m/Y H:i').' por '.($previous->user?->name ?? 'outro usuário').'. Os conflitos vão mostrar o que já existe.',
                'warning'
            );
        }

        $this->dispatchProcessing($batch);

        return $batch->fresh();
    }

    public function dispatchProcessing(ImportBatch $batch): void
    {
        $connection = config('nexus.imports.queue_connection');
        if (! $connection) {
            return;
        }

        ProcessImportBatch::dispatch($batch->id)
            ->onConnection($connection)
            ->onQueue(config('nexus.imports.queue', 'imports'));
    }

    /**
     * Tela assume o processamento quando não há worker ou ele parou.
     */
    public function shouldDriveFromUi(ImportBatch $batch): bool
    {
        if (! $batch->isProcessing()) {
            return false;
        }
        if (! config('nexus.imports.queue_connection')) {
            return true;
        }
        $stale = (int) config('nexus.imports.stale_seconds', 12);
        $last = $batch->heartbeat_at ?? $batch->updated_at;

        return $last === null || $last->lt(now()->subSeconds($stale));
    }

    /**
     * Avança o lote em blocos até esgotar o orçamento. Idempotente e com trava atômica.
     */
    public function advance(ImportBatch $batch, float $budgetSeconds = 1.5): ImportBatch
    {
        if (! $this->claim($batch)) {
            return $batch->fresh();
        }

        $deadline = microtime(true) + $budgetSeconds;

        try {
            do {
                $batch->refresh();
                if (! $batch->isProcessing()) {
                    break;
                }
                $this->performStep($batch);
                $batch->forceFill(['heartbeat_at' => now(), 'locked_until' => now()->addSeconds(self::LOCK_SECONDS)])->saveQuietly();
            } while (microtime(true) < $deadline);
        } catch (ValidationException $e) {
            $this->fail($batch, collect($e->errors())->flatten()->first() ?: 'Planilha inválida.');
        } catch (Throwable $e) {
            report($e);
            $this->fail($batch, 'Erro inesperado ao processar a planilha. Tente novamente ou fale com o suporte.');
        } finally {
            ImportBatch::query()->whereKey($batch->id)->update(['locked_until' => null]);
        }

        return $batch->fresh();
    }

    public function resolve(ImportBatch $batch, ImportRow $row, string $resolution, User $user): void
    {
        Gate::forUser($user)->authorize('review', $batch);
        abort_unless((int) $row->import_batch_id === (int) $batch->id, 404);

        if (! in_array($resolution, $row->allowedResolutions(), true)) {
            throw ValidationException::withMessages(['resolution' => 'Esta opção não vale para esta linha.']);
        }
        if ($resolution === ImportRow::RESOLUTION_REPLACE) {
            $this->assertCanReplace($row, $user);
        }

        $row->update(['resolution' => $resolution]);
    }

    /**
     * @return int linhas alteradas
     */
    public function bulkResolve(ImportBatch $batch, string $resolution, User $user, ?string $conflictType = null): int
    {
        Gate::forUser($user)->authorize('review', $batch);

        $rows = $batch->rows()
            ->where('status', ImportRow::STATUS_CONFLICT)
            ->when($conflictType, fn ($q) => $q->where('conflict_type', $conflictType))
            ->with('conflictEvent')
            ->get();

        $changed = 0;
        foreach ($rows as $row) {
            if (! in_array($resolution, $row->allowedResolutions(), true)) {
                continue;
            }
            if ($resolution === ImportRow::RESOLUTION_REPLACE && ! $this->userCanReplace($row, $user)) {
                continue;
            }
            $row->update(['resolution' => $resolution]);
            $changed++;
        }

        return $changed;
    }

    /**
     * Edita os campos brutos da linha e reavalia (validação + conflitos).
     *
     * @param  array<string, mixed>  $values
     */
    public function updateRow(ImportBatch $batch, ImportRow $row, array $values, User $user): ImportRow
    {
        Gate::forUser($user)->authorize('review', $batch);
        abort_unless((int) $row->import_batch_id === (int) $batch->id, 404);

        $raw = $row->raw ?? [];
        foreach ($values as $key => $value) {
            $raw[SpreadsheetReader::headerKey((string) $key)] = is_string($value) ? trim($value) : $value;
        }

        $row->raw = $raw;
        $row->edited = true;
        $row->resolution = null;
        $this->definition($batch)->evaluate($batch, [$row], $user);
        $row->save();

        $this->recount($batch);
        $this->step($batch, 'row_edited', 'Linha '.$row->row_number.' editada na revisão.', 'info');

        return $row->fresh();
    }

    public function confirm(ImportBatch $batch, User $user, ?string $justification): ImportBatch
    {
        Gate::forUser($user)->authorize('review', $batch);

        $pending = $batch->rows()->where('status', ImportRow::STATUS_CONFLICT)->whereNull('resolution')->count();
        if ($pending > 0) {
            throw ValidationException::withMessages([
                'confirm' => "Ainda há {$pending} conflito(s) sem decisão.",
            ]);
        }

        $replacing = $batch->rows()->where('resolution', ImportRow::RESOLUTION_REPLACE)->with('conflictEvent')->get();
        $justification = trim((string) $justification);
        if ($replacing->isNotEmpty() && mb_strlen($justification) < 10) {
            throw ValidationException::withMessages([
                'justification' => 'Explique em pelo menos 10 caracteres por que eventos existentes serão substituídos.',
            ]);
        }
        foreach ($replacing as $row) {
            $this->assertCanReplace($row, $user);
        }

        DB::transaction(function () use ($batch, $user, $justification) {
            $batch->rows()
                ->whereNull('applied_action')
                ->where(function ($q) {
                    $q->where('status', ImportRow::STATUS_INVALID)
                        ->orWhereIn('resolution', [ImportRow::RESOLUTION_SKIP, ImportRow::RESOLUTION_KEEP])
                        ->orWhereNull('resolution');
                })
                ->update(['applied_action' => 'skipped', 'applied_at' => now()]);

            $toApply = $batch->rows()->whereNull('applied_action')->count();
            $skipped = $batch->rows()->where('applied_action', 'skipped')->count();

            $batch->update([
                'status' => ImportBatch::STATUS_APPLYING,
                'confirmed_by' => $user->id,
                'confirmed_at' => now(),
                'justification' => $justification !== '' ? $justification : null,
                'apply_total' => $toApply,
                'applied_rows' => 0,
                'skipped_count' => $skipped,
                'progress' => 0,
            ]);
        });

        $batch->refresh();
        $this->step($batch, 'confirmed', "Importação confirmada por {$user->name}: {$batch->apply_total} linha(s) para gravar, {$batch->skipped_count} ignorada(s).", 'success');

        if ($batch->apply_total === 0) {
            $this->complete($batch);
        } else {
            $this->dispatchProcessing($batch);
        }

        return $batch->fresh();
    }

    public function cancel(ImportBatch $batch, User $user): void
    {
        Gate::forUser($user)->authorize('cancel', $batch);

        $batch->update(['status' => ImportBatch::STATUS_CANCELLED, 'finished_at' => now(), 'locked_until' => null]);
        $this->deleteFile($batch);
        $this->step($batch, 'cancelled', "Importação cancelada por {$user->name}. Nada foi gravado na agenda.", 'neutral');
    }

    public function step(ImportBatch $batch, string $key, string $message, string $tone = 'info'): void
    {
        ImportBatchStep::query()->create([
            'import_batch_id' => $batch->id,
            'key' => $key,
            'tone' => $tone,
            'message' => mb_substr($message, 0, 500),
        ]);
    }

    public function recount(ImportBatch $batch): void
    {
        $counts = $batch->rows()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $batch->update([
            'valid_rows' => (int) ($counts[ImportRow::STATUS_VALID] ?? 0),
            'invalid_rows' => (int) ($counts[ImportRow::STATUS_INVALID] ?? 0),
            'conflict_rows' => (int) ($counts[ImportRow::STATUS_CONFLICT] ?? 0),
        ]);
    }

    public function deleteFile(ImportBatch $batch): void
    {
        if ($batch->stored_path !== '' && Storage::disk('local')->exists($batch->stored_path)) {
            Storage::disk('local')->delete($batch->stored_path);
        }
    }

    private function claim(ImportBatch $batch): bool
    {
        $now = now();

        return ImportBatch::query()
            ->whereKey($batch->id)
            ->whereIn('status', [ImportBatch::STATUS_UPLOADED, ImportBatch::STATUS_PARSING, ImportBatch::STATUS_APPLYING])
            ->where(fn ($q) => $q->whereNull('locked_until')->orWhere('locked_until', '<', $now))
            ->update(['locked_until' => $now->copy()->addSeconds(self::LOCK_SECONDS)]) === 1;
    }

    private function performStep(ImportBatch $batch): void
    {
        match ($batch->status) {
            ImportBatch::STATUS_UPLOADED => $this->readFile($batch),
            ImportBatch::STATUS_PARSING => $this->evaluateChunk($batch),
            ImportBatch::STATUS_APPLYING => $this->applyChunk($batch),
            default => null,
        };
    }

    private function readFile(ImportBatch $batch): void
    {
        $definition = $this->definition($batch);
        $path = Storage::disk('local')->path($batch->stored_path);
        if (! is_file($path)) {
            throw ValidationException::withMessages(['file' => 'O arquivo enviado não está mais disponível.']);
        }

        $extension = pathinfo($batch->stored_path, PATHINFO_EXTENSION);
        $result = $this->reader->read($path, $extension, (int) config('nexus.imports.max_rows', 2000), $definition->sheetName());

        if ($result['rows'] === []) {
            throw ValidationException::withMessages(['file' => 'Nenhuma linha de evento encontrada. Confira se a primeira linha tem os títulos das colunas.']);
        }

        $missing = array_diff(EventImportDefinition::REQUIRED_HEADERS, EventImportDefinition::canonicalHeaders($result['headers']));
        if ($missing !== []) {
            throw ValidationException::withMessages(['file' => 'Faltam colunas obrigatórias: '.implode(', ', $missing).'. Baixe o modelo para ver o formato.']);
        }

        $now = now();
        foreach (array_chunk($result['rows'], 200) as $chunk) {
            ImportRow::query()->insert(array_map(fn (array $r) => [
                'import_batch_id' => $batch->id,
                'row_number' => $r['row'],
                'raw' => json_encode($r['values'], JSON_UNESCAPED_UNICODE),
                'status' => ImportRow::STATUS_PENDING,
                'edited' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ], $chunk));
        }

        $total = count($result['rows']);
        $batch->update([
            'status' => ImportBatch::STATUS_PARSING,
            'total_rows' => $total,
            'processed_rows' => 0,
            'progress' => 5,
        ]);
        $this->step($batch, 'reading', "Planilha lida: {$total} linha(s) de evento.", 'success');
        $this->step($batch, 'validating', 'Validando datas, tipos, locais e permissões e procurando conflitos…', 'info');
    }

    private function evaluateChunk(ImportBatch $batch): void
    {
        $rows = $batch->rows()
            ->where('status', ImportRow::STATUS_PENDING)
            ->orderBy('row_number')
            ->limit((int) config('nexus.imports.evaluate_chunk', 50))
            ->get();

        if ($rows->isEmpty()) {
            $this->recount($batch);
            $batch->refresh();
            $batch->update(['status' => ImportBatch::STATUS_REVIEW, 'progress' => 100, 'processed_rows' => $batch->total_rows]);
            $this->step(
                $batch,
                'review',
                "Pronto para revisão: {$batch->valid_rows} válida(s), {$batch->conflict_rows} com conflito, {$batch->invalid_rows} com erro.",
                $batch->conflict_rows + $batch->invalid_rows > 0 ? 'warning' : 'success'
            );

            return;
        }

        $owner = $batch->user;
        $this->definition($batch)->evaluate($batch, $rows->all(), $owner);
        DB::transaction(fn () => $rows->each->save());

        $processed = $batch->rows()->where('status', '!=', ImportRow::STATUS_PENDING)->count();
        $batch->update([
            'processed_rows' => $processed,
            'progress' => (int) min(99, 5 + floor(($processed / max(1, $batch->total_rows)) * 95)),
        ]);
    }

    private function applyChunk(ImportBatch $batch): void
    {
        $rows = $batch->rows()
            ->whereNull('applied_action')
            ->orderBy('row_number')
            ->limit((int) config('nexus.imports.apply_chunk', 20))
            ->with('conflictEvent')
            ->get();

        if ($rows->isEmpty()) {
            $this->complete($batch);

            return;
        }

        $user = $batch->confirmer ?? $batch->user;
        CauserResolver::setCauser($user);
        $definition = $this->definition($batch);

        foreach ($rows as $row) {
            try {
                $result = DB::transaction(fn () => $definition->apply($batch, $row, $user));
                $row->update([
                    'applied_action' => $result['action'],
                    'event_id' => $result['event_id'],
                    'before' => $result['before'],
                    'after' => $result['after'],
                    'applied_at' => now(),
                ]);
            } catch (ValidationException $e) {
                $row->update(['applied_action' => 'failed', 'apply_error' => mb_substr((string) collect($e->errors())->flatten()->first(), 0, 500), 'applied_at' => now()]);
            } catch (Throwable $e) {
                report($e);
                $row->update(['applied_action' => 'failed', 'apply_error' => 'Erro inesperado ao gravar esta linha.', 'applied_at' => now()]);
            }
        }

        $done = $batch->rows()->whereIn('applied_action', ['created', 'updated', 'failed'])->count();
        $batch->update([
            'applied_rows' => $done,
            'progress' => (int) min(99, floor(($done / max(1, $batch->apply_total)) * 100)),
        ]);
    }

    private function complete(ImportBatch $batch): void
    {
        $counts = $batch->rows()
            ->selectRaw('applied_action, count(*) as total')
            ->groupBy('applied_action')
            ->pluck('total', 'applied_action');

        $batch->update([
            'status' => ImportBatch::STATUS_COMPLETED,
            'progress' => 100,
            'created_count' => (int) ($counts['created'] ?? 0),
            'updated_count' => (int) ($counts['updated'] ?? 0),
            'skipped_count' => (int) ($counts['skipped'] ?? 0),
            'failed_count' => (int) ($counts['failed'] ?? 0),
            'applied_rows' => (int) (($counts['created'] ?? 0) + ($counts['updated'] ?? 0) + ($counts['failed'] ?? 0)),
            'finished_at' => now(),
        ]);
        $batch->refresh();

        $this->step(
            $batch,
            'completed',
            "Importação concluída: {$batch->created_count} criado(s), {$batch->updated_count} substituído(s), {$batch->skipped_count} ignorado(s)".($batch->failed_count ? ", {$batch->failed_count} com falha" : '').'.',
            $batch->failed_count ? 'warning' : 'success'
        );
    }

    private function fail(ImportBatch $batch, string $message): void
    {
        $batch->update([
            'status' => ImportBatch::STATUS_FAILED,
            'error_message' => mb_substr($message, 0, 500),
            'finished_at' => now(),
        ]);
        $this->step($batch, 'failed', $message, 'danger');
    }

    private function userCanReplace(ImportRow $row, User $user): bool
    {
        return $row->conflictEvent !== null
            && ! ($row->display['conflict_locked'] ?? false)
            && Gate::forUser($user)->allows('update', $row->conflictEvent);
    }

    private function assertCanReplace(ImportRow $row, User $user): void
    {
        $row->loadMissing('conflictEvent');
        if (! $this->userCanReplace($row, $user)) {
            throw ValidationException::withMessages([
                'resolution' => "Linha {$row->row_number}: você não pode substituir o evento existente.",
            ]);
        }
    }

    private function humanSize(int $bytes): string
    {
        return $bytes >= 1048576
            ? number_format($bytes / 1048576, 1, ',', '.').' MB'
            : max(1, (int) round($bytes / 1024)).' KB';
    }
}
