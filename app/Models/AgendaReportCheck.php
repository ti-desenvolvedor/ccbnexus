<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgendaReportCheck extends Model
{
    protected $fillable = ['agenda_report_id', 'user_id', 'checked_at'];

    protected $casts = ['checked_at' => 'datetime'];

    public function report(): BelongsTo
    {
        return $this->belongsTo(AgendaReport::class, 'agenda_report_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
