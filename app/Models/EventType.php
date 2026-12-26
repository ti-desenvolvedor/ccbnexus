<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class EventType extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'name',
        'full_name',
        'slug',
        'is_active',
        'sort_order',
        'meta',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'meta' => 'array',
    ];

    public function audiencePreset(): HasOne
    {
        return $this->hasOne(EventTypeAudiencePreset::class);
    }

    /**
     * @return list<string> regional | administration
     */
    public function allowedScopes(): array
    {
        $scopes = $this->meta['allowed_scopes'] ?? ['regional'];
        if (! is_array($scopes) || $scopes === []) {
            return ['regional'];
        }

        return array_values(array_unique(array_map('strval', $scopes)));
    }

    public function allowsAdministrationScope(): bool
    {
        return in_array('administration', $this->allowedScopes(), true);
    }

    public function allowsRegionalScopeOnly(): bool
    {
        return $this->allowedScopes() === ['regional'];
    }

    /** Sigla com o nome por extenso, para escolher o tipo pelo nome completo. */
    public function getSelectLabelAttribute(): string
    {
        $full = trim((string) $this->full_name);

        return $full === '' || mb_strtolower($full) === mb_strtolower($this->name)
            ? (string) $this->name
            : $this->name.' — '.$full;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'full_name', 'slug', 'is_active', 'sort_order', 'meta'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
