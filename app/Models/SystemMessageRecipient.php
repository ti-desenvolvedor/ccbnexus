<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemMessageRecipient extends Model
{
    public const STATUS_NONE = 'none';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    protected $fillable = [
        'system_message_id',
        'user_id',
        'read_at',
        'email_status',
        'whatsapp_status',
        'delivery_meta',
    ];

    protected $casts = [
        'read_at' => 'datetime',
        'delivery_meta' => 'array',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(SystemMessage::class, 'system_message_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }
}
