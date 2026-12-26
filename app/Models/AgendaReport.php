<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Revisão do caderno anual da agenda (PDF) de uma regional.
 * `document` é a cópia congelada do que foi gerado: a revisão não muda quando a agenda muda.
 */
class AgendaReport extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_APPROVED = 'approved';

    /** Tudo menos `document`, que pode ter centenas de KB. */
    public const LIGHT_COLUMNS = [
        'id', 'regional_id', 'administration_id', 'year', 'revision', 'status', 'settings', 'event_count', 'created_by',
        'approved_by', 'approved_at', 'rejected_by', 'rejected_at', 'rejection_reason', 'created_at', 'updated_at',
        'deleted_at', 'deleted_by', 'deletion_reason',
    ];

    protected $fillable = [
        'regional_id',
        'administration_id',
        'year',
        'revision',
        'status',
        'settings',
        'document',
        'event_count',
        'created_by',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'deleted_by',
        'deletion_reason',
    ];

    protected $casts = [
        'year' => 'integer',
        'revision' => 'integer',
        'settings' => 'array',
        'document' => 'array',
        'event_count' => 'integer',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function regional(): BelongsTo
    {
        return $this->belongsTo(Regional::class);
    }

    public function administration(): BelongsTo
    {
        return $this->belongsTo(Administration::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function checks(): HasMany
    {
        return $this->hasMany(AgendaReportCheck::class);
    }

    /**
     * Sem administração = caderno da regional; com administração = caderno só daquela administração.
     */
    public function scopeForScope(Builder $query, int $regionalId, int $year, ?int $administrationId = null): Builder
    {
        $query->where('regional_id', $regionalId)->where('year', $year);

        return $administrationId === null
            ? $query->whereNull('administration_id')
            : $query->where('administration_id', $administrationId);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function label(): string
    {
        return sprintf('R%02d', $this->revision);
    }

    public function fileName(): string
    {
        $this->loadMissing(['regional:id,slug', 'administration:id,slug']);

        return sprintf(
            'agenda-%s%s-%d-%s.pdf',
            $this->regional?->slug ?: 'regional',
            $this->administration?->slug ? '-'.$this->administration->slug : '',
            $this->year,
            mb_strtolower($this->label()),
        );
    }
}
