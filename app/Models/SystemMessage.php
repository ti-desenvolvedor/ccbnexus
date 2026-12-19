<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SystemMessage extends Model
{
    use LogsActivity;

    public const KIND_MESSAGE = 'message';

    public const KIND_ALERT = 'alert';

    public const KIND_NOTICE = 'notice';

    /** @var array<string, array{label: string, tone: string}> */
    public const KINDS = [
        self::KIND_ALERT => ['label' => 'Alerta', 'tone' => 'warning'],
        self::KIND_NOTICE => ['label' => 'Aviso', 'tone' => 'info'],
        self::KIND_MESSAGE => ['label' => 'Mensagem', 'tone' => 'neutral'],
    ];

    /** @var array<string, array{label: string, severity: string, tone: string}> */
    public const ALERT_TYPES = [
        'super_admin_granted' => ['label' => 'Super-administrador', 'severity' => 'Crítico', 'tone' => 'danger'],
        'high_role_granted' => ['label' => 'Papel elevado', 'severity' => 'Alto', 'tone' => 'danger'],
        'two_factor_disabled' => ['label' => '2FA desativado', 'severity' => 'Alto', 'tone' => 'danger'],
        'impersonation_started' => ['label' => 'Personificação', 'severity' => 'Atenção', 'tone' => 'warning'],
        'two_factor_challenge_locked' => ['label' => 'Bloqueio 2FA', 'severity' => 'Atenção', 'tone' => 'warning'],
        'login_lockout' => ['label' => 'Login bloqueado', 'severity' => 'Atenção', 'tone' => 'warning'],
    ];

    protected $fillable = [
        'kind',
        'subject',
        'body',
        'regional_id',
        'created_by',
        'source_type',
        'source_id',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    public function regional(): BelongsTo
    {
        return $this->belongsTo(Regional::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(SystemMessageRecipient::class);
    }

    /**
     * @return array{kind: string, type: string|null, severity: string|null, tone: string}
     */
    public function presentation(): array
    {
        $kind = self::KINDS[$this->kind] ?? ['label' => ucfirst((string) $this->kind), 'tone' => 'neutral'];
        $type = $this->kind === self::KIND_ALERT ? (self::ALERT_TYPES[$this->meta['type'] ?? ''] ?? null) : null;

        return [
            'kind' => $kind['label'],
            'type' => $type['label'] ?? null,
            'severity' => $type['severity'] ?? null,
            'tone' => $type['tone'] ?? $kind['tone'],
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['kind', 'subject', 'regional_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
