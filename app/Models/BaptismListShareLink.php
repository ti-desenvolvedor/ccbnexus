<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Link público, só de leitura, para revisar uma lista de batismos sem login.
 * O token em claro fica cifrado (para voltar a copiar o link); a busca usa só o hash.
 */
class BaptismListShareLink extends Model
{
    public const KIND_PREVIEW = 'preview';

    public const KIND_APPROVED = 'approved';

    public const KINDS = [self::KIND_PREVIEW, self::KIND_APPROVED];

    protected $fillable = [
        'regional_id',
        'issue_date',
        'baptism_list_report_id',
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
        'issue_date' => 'date',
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

    public function report(): BelongsTo
    {
        return $this->belongsTo(BaptismListReport::class, 'baptism_list_report_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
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
        return $this->kind === self::KIND_APPROVED
            ? route('baptism-list.shared.approved', $this->token)
            : route('baptism-list.shared', $this->token);
    }
}
