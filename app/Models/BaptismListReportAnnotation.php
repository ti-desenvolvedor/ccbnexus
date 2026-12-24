<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ajuste apontado num ponto da folha durante a conferência (posição em % da folha A4).
 */
class BaptismListReportAnnotation extends Model
{
    protected $fillable = [
        'baptism_list_report_id',
        'user_id',
        'guest_name',
        'ip_address',
        'section_key',
        'page',
        'x_pct',
        'y_pct',
        'body',
        'resolved_at',
        'resolved_by',
    ];

    protected $hidden = ['ip_address'];

    protected $casts = [
        'page' => 'integer',
        'x_pct' => 'float',
        'y_pct' => 'float',
        'resolved_at' => 'datetime',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(BaptismListReport::class, 'baptism_list_report_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('resolved_at');
    }

    public function isOpen(): bool
    {
        return $this->resolved_at === null;
    }
}
