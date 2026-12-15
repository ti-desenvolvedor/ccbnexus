<?php

namespace App\Models;

use App\Support\PasswordStrength;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use LogsActivity;
    use Notifiable;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'password_strength',
        'phone',
        'profile_photo_path',
        'regional_id',
        'administration_id',
        'prayer_house_id',
        'list_per_page',
        'ui_theme',
        'ui_palette',
        'ui_sidebar',
        'ui_preferences',
    ];

    /**
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_super_admin' => 'boolean',
        'ui_preferences' => 'array',
        'two_factor_secret' => 'encrypted',
        'two_factor_recovery_codes' => 'encrypted:array',
        'two_factor_confirmed_at' => 'datetime',
    ];

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    public function regional(): BelongsTo
    {
        return $this->belongsTo(Regional::class);
    }

    public function administration(): BelongsTo
    {
        return $this->belongsTo(Administration::class);
    }

    public function prayerHouse(): BelongsTo
    {
        return $this->belongsTo(PrayerHouse::class);
    }

    public function scopedRoleAssignments(): HasMany
    {
        return $this->hasMany(ScopedRoleAssignment::class);
    }

    public function passwordStrengthLabel(): string
    {
        return PasswordStrength::label($this->password_strength);
    }

    public function passwordStrengthTone(): string
    {
        return PasswordStrength::tone($this->password_strength);
    }

    public function passwordNeedsChange(): bool
    {
        return PasswordStrength::needsChange($this->password_strength);
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'name', 'email', 'phone', 'password_strength', 'regional_id', 'administration_id', 'prayer_house_id',
                'list_per_page', 'ui_theme', 'ui_palette', 'ui_sidebar', 'is_super_admin', 'email_verified_at',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function profileInitials(): string
    {
        return collect(explode(' ', (string) $this->name))
            ->filter()
            ->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: '?';
    }

    public function hasProfilePhoto(): bool
    {
        return filled($this->profile_photo_path)
            && Storage::disk('public')->exists($this->profile_photo_path);
    }

    public function profilePhotoUrl(): ?string
    {
        if (! $this->hasProfilePhoto()) {
            return null;
        }

        // Caminho raiz-relativo: sobrevive a APP_URL desalinhado (ex.: .env com URL de prod no Herd local).
        $path = '/storage/'.ltrim((string) $this->profile_photo_path, '/');
        $version = $this->updated_at?->timestamp ?? time();

        return $path.'?v='.$version;
    }

    public function resolvedListPerPage(): int
    {
        $min = (int) config('nexus.pagination.per_page_min', 5);
        $max = (int) config('nexus.pagination.per_page_max', 200);
        $default = (int) config('nexus.pagination.default', 20);
        $value = (int) ($this->list_per_page ?? $default);

        return max($min, min($max, $value > 0 ? $value : $default));
    }

    public function resolvedUiTheme(): string
    {
        $allowed = config('nexus.ui.themes', ['light', 'dark']);
        $theme = $this->ui_theme ?? config('nexus.ui.default_theme', 'light');

        return in_array($theme, $allowed, true) ? $theme : 'light';
    }

    public function resolvedUiPalette(): string
    {
        $allowed = config('nexus.ui.palettes', ['blue']);
        $palette = $this->ui_palette ?? config('nexus.ui.default_palette', 'blue');

        return in_array($palette, $allowed, true) ? $palette : 'blue';
    }

    public function resolvedUiSidebar(): string
    {
        $allowed = config('nexus.ui.sidebar_modes', ['expanded', 'icons']);
        $sidebar = $this->ui_sidebar ?? config('nexus.ui.default_sidebar', 'expanded');

        return in_array($sidebar, $allowed, true) ? $sidebar : 'expanded';
    }

    /**
     * Subir a versão reabre o tour para todos depois de uma mudança grande no painel.
     */
    public const ONBOARDING_VERSION = 1;

    public function needsOnboarding(): bool
    {
        $onboarding = $this->ui_preferences['onboarding'] ?? null;

        return ! is_array($onboarding) || (int) ($onboarding['version'] ?? 0) < self::ONBOARDING_VERSION;
    }

    public function markOnboardingSeen(string $outcome): void
    {
        $preferences = is_array($this->ui_preferences) ? $this->ui_preferences : [];
        $preferences['onboarding'] = [
            'version' => self::ONBOARDING_VERSION,
            'outcome' => in_array($outcome, ['completed', 'skipped'], true) ? $outcome : 'skipped',
            'at' => now()->toIso8601String(),
        ];
        $this->ui_preferences = $preferences;
        $this->save();
    }

    /**
     * @return array<string, string> id do tutorial => data ISO em que foi concluído
     */
    public function tutorialsSeen(): array
    {
        $seen = $this->ui_preferences['tutorials'] ?? [];

        return is_array($seen) ? array_filter($seen, 'is_string') : [];
    }

    public function markTutorialSeen(string $tutorial): void
    {
        if (! in_array($tutorial, \App\Support\NexusTutorials::IDS, true)) {
            return;
        }

        $preferences = is_array($this->ui_preferences) ? $this->ui_preferences : [];
        $preferences['tutorials'] = array_merge($this->tutorialsSeen(), [$tutorial => now()->toIso8601String()]);
        $this->ui_preferences = $preferences;
        $this->save();
    }

    /**
     * Páginas fixadas no shell (máx. 8), em ui_preferences.pinned_pages.
     *
     * @return list<array{route: string, label: string, url: string}>
     */
    public function pinnedPages(): array
    {
        $raw = $this->ui_preferences['pinned_pages'] ?? [];
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }
            $route = isset($item['route']) ? (string) $item['route'] : '';
            $label = isset($item['label']) ? (string) $item['label'] : '';
            $url = isset($item['url']) ? (string) $item['url'] : '';
            if ($route === '' || $label === '' || $url === '') {
                continue;
            }
            $out[] = ['route' => $route, 'label' => $label, 'url' => $url];
        }

        return array_values($out);
    }

    /**
     * @return list<int>
     */
    public function accessibleRegionalIds(): array
    {
        if ($this->isSuperAdmin()) {
            return Regional::query()->pluck('id')->all();
        }

        $ids = collect();
        if ($this->regional_id) {
            $ids->push((int) $this->regional_id);
        }
        $this->loadMissing(['administration', 'prayerHouse.administration']);
        if ($this->administration) {
            $ids->push((int) $this->administration->regional_id);
        }
        if ($this->prayerHouse?->administration) {
            $ids->push((int) $this->prayerHouse->administration->regional_id);
        }

        return $ids->unique()->values()->all();
    }

    /**
     * Escrita na secretaria (avisos, alterações, coletas, lista de batismos, quem atende).
     * Ver relatórios não basta.
     */
    public function canMaintainSecretaria(): bool
    {
        return $this->isSuperAdmin()
            || $this->can('editar_evento')
            || $this->can('gerenciar_avisos')
            || $this->can('moderar_conteudo');
    }

    public function canAccessRegional(Regional $regional): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->regional_id === $regional->id) {
            return true;
        }

        if ($this->administration_id && $this->administration?->regional_id === $regional->id) {
            return true;
        }

        if ($this->prayer_house_id && $this->prayerHouse?->administration?->regional_id === $regional->id) {
            return true;
        }

        return false;
    }

    public function canAccessAdministration(Administration $administration): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Atribuições escopadas: só adms geríveis (não “todas da regional”).
        if ($this->scopedRoleAssignments()->exists()) {
            return app(\App\Services\ScopedAccessService::class)
                ->canManageAdministration($this, $administration);
        }

        if ($this->administration_id === $administration->id) {
            return true;
        }

        if ($this->prayer_house_id && $this->prayerHouse?->administration_id === $administration->id) {
            return true;
        }

        // Legacy sem assignments: regional_id já não implica todas as adms.
        return false;
    }

    public function canAccessPrayerHouse(PrayerHouse $prayerHouse): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->prayer_house_id === $prayerHouse->id) {
            return true;
        }

        if ($this->administration_id === $prayerHouse->administration_id) {
            return true;
        }

        return $this->regional_id === $prayerHouse->administration?->regional_id;
    }

    /**
     * Regional operacional derivada do vínculo direto (regional) ou indireto (administração / casa).
     */
    public function organizationalRegionalId(): ?int
    {
        $this->loadMissing(['administration', 'prayerHouse.administration']);
        if ($this->regional_id) {
            return (int) $this->regional_id;
        }
        if ($this->administration_id && $this->administration) {
            return (int) $this->administration->regional_id;
        }
        if ($this->prayer_house_id && $this->prayerHouse?->administration) {
            return (int) $this->prayerHouse->administration->regional_id;
        }

        return null;
    }

    /**
     * Utilizador com `gerenciar_usuarios` pode gerir outro utilizador na mesma árvore regional (super-admin gere todos).
     */
    public function canManageUser(User $target): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (! $this->can('gerenciar_usuarios')) {
            return false;
        }

        if ($target->is_super_admin) {
            return false;
        }

        $targetRegional = $target->organizationalRegionalId();
        if ($targetRegional === null) {
            return false;
        }

        return in_array($targetRegional, $this->accessibleRegionalIds(), true);
    }

    public function canAccessMeetingRoom(MeetingRoom $room): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $room->loadMissing(['owner', 'assignments']);

        $owner = $room->owner;
        if ($owner instanceof Administration && $this->canAccessAdministration($owner)) {
            return true;
        }

        if ($owner instanceof PrayerHouse && $this->canAccessPrayerHouse($owner)) {
            return true;
        }

        foreach ($room->assignments as $assignment) {
            $assignable = $assignment->assignable;
            if ($assignable instanceof Regional && $this->canAccessRegional($assignable)) {
                return true;
            }
            if ($assignable instanceof Administration && $this->canAccessAdministration($assignable)) {
                return true;
            }
            if ($assignable instanceof PrayerHouse && $this->canAccessPrayerHouse($assignable)) {
                return true;
            }
        }

        return false;
    }
}
