<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Link público, só de leitura, do relatório da agenda de um ano.
 * O token em claro fica cifrado (para voltar a copiar o link); a busca usa só o hash.
 */
class AgendaReportShareLink extends Model
{
    public const KIND_PREVIEW = 'preview';

    public const KIND_APPROVED = 'approved';

    public const KINDS = [self::KIND_PREVIEW, self::KIND_APPROVED];

    protected $fillable = [
        'regional_id',
        'administration_id',
        'year',
        'agenda_report_id',
        'kind',
        'token_hash',
        'token',
        'expires_at',
        'revoked_at',
        'revoked_by',
        'created_by',
        'views_count',
        'last_viewed_at',
    ];

    protected $hidden = ['token', 'token_hash'];

    protected $casts = [
        'year' => 'integer',
        'token' => 'encrypted',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
        'last_viewed_at' => 'datetime',
        'views_count' => 'integer',
    ];

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function regional(): BelongsTo
    {
        return $this->belongsTo(Regional::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at')->where('expires_at', '>', now());
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }

    public function url(): string
    {
        return route('agenda-report.shared', $this->token);
    }
}
