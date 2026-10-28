<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Models\Role;

class ScopedRoleAssignment extends Model
{
    use LogsActivity;

    protected $fillable = [
        'user_id',
        'role_id',
        'regional_id',
        'administration_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function regional(): BelongsTo
    {
        return $this->belongsTo(Regional::class);
    }

    public function administration(): BelongsTo
    {
        return $this->belongsTo(Administration::class);
    }

    public function eventTypes(): BelongsToMany
    {
        return $this->belongsToMany(
            EventType::class,
            'scoped_role_assignment_event_type',
            'scoped_role_assignment_id',
            'event_type_id'
        );
    }

    public function isRegionalLevel(): bool
    {
        return $this->administration_id === null;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['user_id', 'role_id', 'regional_id', 'administration_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
