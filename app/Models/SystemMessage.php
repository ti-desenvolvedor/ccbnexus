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

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['kind', 'subject', 'regional_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
