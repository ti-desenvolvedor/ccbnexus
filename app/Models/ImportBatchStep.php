<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatchStep extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'import_batch_id',
        'key',
        'tone',
        'message',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }
}
