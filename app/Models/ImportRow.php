<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportRow extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_VALID = 'valid';

    public const STATUS_INVALID = 'invalid';

    public const STATUS_CONFLICT = 'conflict';

    public const CONFLICT_DUPLICATE = 'duplicate';

    public const CONFLICT_EXTERNAL_KEY = 'external_key';

    public const CONFLICT_ROOM = 'room';

    public const CONFLICT_IN_FILE = 'in_file';

    public const RESOLUTION_CREATE = 'create';

    public const RESOLUTION_KEEP = 'keep';

    public const RESOLUTION_REPLACE = 'replace';

    public const RESOLUTION_SKIP = 'skip';

    protected $fillable = [
        'import_batch_id',
        'row_number',
        'raw',
        'data',
        'display',
        'signature',
        'status',
        'errors',
        'conflict_type',
        'conflict_event_id',
        'resolution',
        'edited',
        'applied_action',
        'event_id',
        'before',
        'after',
        'apply_error',
        'applied_at',
    ];

    protected $casts = [
        'raw' => 'array',
        'data' => 'array',
        'display' => 'array',
        'errors' => 'array',
        'before' => 'array',
        'after' => 'array',
        'edited' => 'boolean',
        'applied_at' => 'datetime',
        'row_number' => 'integer',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }

    public function conflictEvent(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'conflict_event_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return list<string>
     */
    public function allowedResolutions(): array
    {
        if ($this->status === self::STATUS_INVALID) {
            return [self::RESOLUTION_SKIP];
        }

        if ($this->status !== self::STATUS_CONFLICT) {
            return [self::RESOLUTION_CREATE, self::RESOLUTION_SKIP];
        }

        $options = match ($this->conflict_type) {
            self::CONFLICT_DUPLICATE => [self::RESOLUTION_KEEP, self::RESOLUTION_REPLACE, self::RESOLUTION_CREATE],
            self::CONFLICT_EXTERNAL_KEY => [self::RESOLUTION_KEEP, self::RESOLUTION_REPLACE],
            self::CONFLICT_IN_FILE => [self::RESOLUTION_SKIP, self::RESOLUTION_CREATE],
            default => [self::RESOLUTION_SKIP],
        };

        if ($this->display['conflict_locked'] ?? false) {
            $options = array_values(array_diff($options, [self::RESOLUTION_REPLACE]));
        }

        return $options;
    }

    public function conflictLabel(): string
    {
        return match ($this->conflict_type) {
            self::CONFLICT_DUPLICATE => 'Evento parecido já existe',
            self::CONFLICT_EXTERNAL_KEY => 'Já importado antes',
            self::CONFLICT_ROOM => 'Sala ocupada',
            self::CONFLICT_IN_FILE => 'Repetido na planilha',
            default => 'Conflito',
        };
    }

    public static function resolutionLabel(?string $resolution): string
    {
        return match ($resolution) {
            self::RESOLUTION_CREATE => 'Criar novo',
            self::RESOLUTION_KEEP => 'Manter existente',
            self::RESOLUTION_REPLACE => 'Substituir existente',
            self::RESOLUTION_SKIP => 'Ignorar',
            default => 'Decidir',
        };
    }
}
