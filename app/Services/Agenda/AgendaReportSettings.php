<?php

namespace App\Services\Agenda;

use App\Models\AgendaReportDefault;
use App\Models\EventType;
use App\Models\User;

/**
 * Configuração do relatório da agenda: filtros, abrangência, eventos tirados, páginas, feriados,
 * legenda, texto de cada cor e título.
 * Tudo o que entra passa por normalize(); valores fora da lista voltam ao padrão.
 */
class AgendaReportSettings
{
    public const PAGES = [
        'cover' => 'Capa',
        'index' => 'Índice',
        'listing' => 'Listagem geral',
        'notes' => 'Anotações',
        'end_cover' => 'Capa final',
    ];

    public const STATUSES = [
        'draft' => 'Rascunho',
        'pending_approval' => 'Pendente',
        'published' => 'Publicado',
    ];

    public const CHANNELS = [
        'bulletin' => 'Lista de batismos',
        'whatsapp' => 'WhatsApp',
        'bulletin_only' => 'Só boletim',
        'whatsapp_only' => 'Só WhatsApp',
    ];

    /** Caderno da regional. */
    public const SCOPES_REGIONAL = [
        'all' => 'Toda a regional',
        'regional' => 'Só os eventos regionais',
    ];

    /** Caderno de uma administração. */
    public const SCOPES_ADMINISTRATION = [
        'administration' => 'Só desta administração',
        'administration_regional' => 'Desta administração e os eventos regionais',
    ];

    /** Abrangências em que eventos regionais e de administração aparecem juntos. */
    public const MIXED_SCOPES = ['all', 'administration_regional'];

    public const TITLE_MAX = 40;

    public const LEGEND_MAX = 40;

    public const EXCLUDED_MAX = 2000;

    /**
     * @return array{title: string, event_type_id: ?int, channel: string, status: string, scope: string, mark_regional: bool, excluded_events: list<int>, pages: array<string, bool>, holidays: bool, legend: bool, color_labels: array<string, string>}
     */
    public static function defaults(bool $forAdministration = false): array
    {
        return [
            'title' => 'Agenda',
            'event_type_id' => null,
            'channel' => '',
            'status' => '',
            'scope' => $forAdministration ? 'administration' : 'all',
            'mark_regional' => true,
            'excluded_events' => [],
            'pages' => array_fill_keys(array_keys(self::PAGES), true),
            'holidays' => true,
            'legend' => true,
            'color_labels' => array_fill_keys(AgendaReportColors::keys(), ''),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function scopes(bool $forAdministration): array
    {
        return $forAdministration ? self::SCOPES_ADMINISTRATION : self::SCOPES_REGIONAL;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{title: string, event_type_id: ?int, channel: string, status: string, scope: string, mark_regional: bool, excluded_events: list<int>, pages: array<string, bool>, holidays: bool, legend: bool, color_labels: array<string, string>}
     */
    public function normalize(array $input, bool $forAdministration = false): array
    {
        $settings = self::defaults($forAdministration);

        $title = trim(preg_replace('/\s+/u', ' ', (string) ($input['title'] ?? '')) ?? '');
        if ($title !== '') {
            $settings['title'] = mb_substr($title, 0, self::TITLE_MAX);
        }

        $typeId = $input['event_type_id'] ?? null;
        if (is_numeric($typeId) && (int) $typeId > 0
            && EventType::query()->whereKey((int) $typeId)->where('is_active', true)->exists()) {
            $settings['event_type_id'] = (int) $typeId;
        }

        $channel = (string) ($input['channel'] ?? '');
        $settings['channel'] = isset(self::CHANNELS[$channel]) ? $channel : '';

        $status = (string) ($input['status'] ?? '');
        $settings['status'] = isset(self::STATUSES[$status]) ? $status : '';

        $scope = is_string($input['scope'] ?? null) ? $input['scope'] : '';
        if (isset(self::scopes($forAdministration)[$scope])) {
            $settings['scope'] = $scope;
        }

        $excluded = is_array($input['excluded_events'] ?? null) ? $input['excluded_events'] : [];
        $excluded = array_values(array_unique(array_map('intval', array_filter($excluded, fn ($id): bool => is_numeric($id) && (int) $id > 0))));
        sort($excluded);
        $settings['excluded_events'] = array_slice($excluded, 0, self::EXCLUDED_MAX);

        $pages = is_array($input['pages'] ?? null) ? $input['pages'] : [];
        foreach (array_keys(self::PAGES) as $key) {
            if (array_key_exists($key, $pages)) {
                $settings['pages'][$key] = (bool) $pages[$key];
            }
        }

        foreach (['holidays', 'legend', 'mark_regional'] as $flag) {
            if (array_key_exists($flag, $input)) {
                $settings[$flag] = (bool) $input[$flag];
            }
        }

        $labels = is_array($input['color_labels'] ?? null) ? $input['color_labels'] : [];
        foreach (AgendaReportColors::keys() as $key) {
            $label = trim(preg_replace('/\s+/u', ' ', is_string($labels[$key] ?? null) ? $labels[$key] : '') ?? '');
            $settings['color_labels'][$key] = mb_substr($label, 0, self::LEGEND_MAX);
        }

        return $settings;
    }

    /**
     * Padrão da administração; sem padrão próprio, herda o da regional com a abrangência da administração.
     *
     * @return array{title: string, event_type_id: ?int, channel: string, status: string, scope: string, mark_regional: bool, excluded_events: list<int>, pages: array<string, bool>, holidays: bool, legend: bool, color_labels: array<string, string>}
     */
    public function forRegional(int $regionalId, ?int $administrationId = null): array
    {
        $stored = null;
        if ($administrationId !== null) {
            $stored = $this->stored($regionalId, $administrationId);
        }
        $stored ??= $this->stored($regionalId, null) ?? [];

        return $this->normalize($stored, $administrationId !== null);
    }

    /**
     * Quem chama valida a permissão (policy `generate`). Os eventos tirados valem só para a revisão.
     *
     * @param  array<string, mixed>  $input
     * @return array{title: string, event_type_id: ?int, channel: string, status: string, scope: string, mark_regional: bool, excluded_events: list<int>, pages: array<string, bool>, holidays: bool, legend: bool, color_labels: array<string, string>}
     */
    public function saveDefault(int $regionalId, array $input, User $user, ?int $administrationId = null): array
    {
        $settings = $this->normalize($input, $administrationId !== null);
        $stored = ['excluded_events' => []] + $settings;

        $default = AgendaReportDefault::query()->updateOrCreate(
            ['regional_id' => $regionalId, 'administration_id' => $administrationId],
            ['settings' => $stored, 'updated_by' => $user->id],
        );

        activity()
            ->performedOn($default)
            ->causedBy($user)
            ->event('agenda_report_default_saved')
            ->withProperties(['regional_id' => $regionalId, 'administration_id' => $administrationId, 'settings' => $stored])
            ->log('Padrão do relatório da agenda salvo');

        return $settings;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function stored(int $regionalId, ?int $administrationId): ?array
    {
        $stored = AgendaReportDefault::query()
            ->where('regional_id', $regionalId)
            ->when(
                $administrationId === null,
                fn ($query) => $query->whereNull('administration_id'),
                fn ($query) => $query->where('administration_id', $administrationId),
            )
            ->value('settings');

        if (is_string($stored)) {
            $stored = json_decode($stored, true);
        }

        return is_array($stored) ? $stored : null;
    }
}
