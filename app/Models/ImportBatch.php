<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ImportBatch extends Model
{
    use LogsActivity;

    public const TYPE_EVENTS = 'events';

    public const STATUS_UPLOADED = 'uploaded';

    public const STATUS_PARSING = 'parsing';

    public const STATUS_REVIEW = 'review';

    public const STATUS_APPLYING = 'applying';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'uuid',
        'type',
        'user_id',
        'regional_id',
        'administration_id',
        'original_name',
        'stored_path',
        'file_hash',
        'file_size',
        'status',
        'total_rows',
        'processed_rows',
        'valid_rows',
        'invalid_rows',
        'conflict_rows',
        'apply_total',
        'applied_rows',
        'created_count',
        'updated_count',
        'skipped_count',
        'failed_count',
        'progress',
        'justification',
        'confirmed_by',
        'confirmed_at',
        'started_at',
        'finished_at',
        'locked_until',
        'heartbeat_at',
        'error_message',
    ];

    protected $casts = [
        'confirmed_at' => 'datetime',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'locked_until' => 'datetime',
        'heartbeat_at' => 'datetime',
        'total_rows' => 'integer',
        'processed_rows' => 'integer',
        'valid_rows' => 'integer',
        'invalid_rows' => 'integer',
        'conflict_rows' => 'integer',
        'apply_total' => 'integer',
        'applied_rows' => 'integer',
        'progress' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (ImportBatch $batch): void {
            $batch->uuid = $batch->uuid ?: (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function regional(): BelongsTo
    {
        return $this->belongsTo(Regional::class);
    }

    public function administration(): BelongsTo
    {
        return $this->belongsTo(Administration::class);
    }

    public function rows(): HasMany
    {
        return $this->hasMany(ImportRow::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(ImportBatchStep::class);
    }

    public function isProcessing(): bool
    {
        return in_array($this->status, [self::STATUS_UPLOADED, self::STATUS_PARSING, self::STATUS_APPLYING], true);
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_FAILED, self::STATUS_CANCELLED], true);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_UPLOADED => 'Na fila',
            self::STATUS_PARSING => 'Lendo planilha',
            self::STATUS_REVIEW => 'Aguardando revisão',
            self::STATUS_APPLYING => 'Importando',
            self::STATUS_COMPLETED => 'Concluída',
            self::STATUS_FAILED => 'Falhou',
            self::STATUS_CANCELLED => 'Cancelada',
            default => $this->status,
        };
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            self::STATUS_COMPLETED => 'success',
            self::STATUS_REVIEW => 'warning',
            self::STATUS_FAILED => 'danger',
            self::STATUS_CANCELLED => 'neutral',
            default => 'info',
        };
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('imports')
            ->logOnly(['status', 'regional_id', 'administration_id', 'original_name', 'confirmed_by', 'justification', 'created_count', 'updated_count', 'skipped_count', 'failed_count'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
