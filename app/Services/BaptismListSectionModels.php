<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\BaptismListReportItem;
use App\Models\Regional;
use App\Models\User;
use App\Support\SimpleRichText;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Modelo de exibição de cada secção em tabela no boletim (PDF, PDF Destaque e Word).
 * Tabela: título e linhas data / dia / hora / local. Tabela com descrição: título, linha com a
 * descrição e as linhas. Texto: sem tabela, em parágrafos (padrão das Reuniões Regionais).
 * A coluna de marcação (quem atende) é opcional em qualquer modelo.
 */
class BaptismListSectionModels
{
    public const TEXT = 'texto';

    public const TABLE = 'tabela';

    public const TABLE_DESCRIPTION = 'tabela_descricao';

    public const MODELS = [self::TABLE, self::TABLE_DESCRIPTION];

    public const DESCRIPTION_MAX = 3000;

    public function setModel(BaptismListReport $report, string $sectionKey, string $model, User $user): void
    {
        if (! in_array($model, self::modelsFor($sectionKey), true)) {
            throw ValidationException::withMessages(['sectionModel' => 'Modelo de secção inválido.']);
        }
        $this->store($report, $sectionKey, 'model', $model, $user);
    }

    public function setMarking(BaptismListReport $report, string $sectionKey, bool $marking, User $user): void
    {
        $this->store($report, $sectionKey, 'marking', $marking, $user);
    }

    public function setDescription(BaptismListReport $report, string $sectionKey, string $text, User $user): void
    {
        $text = SimpleRichText::containsMarkup($text)
            ? trim((string) preg_replace('/\s+/u', ' ', SimpleRichText::sanitize($text)))
            : trim((string) preg_replace("/[ \t]+/", ' ', str_replace("\r\n", "\n", $text)));
        if (mb_strlen($text) > self::DESCRIPTION_MAX) {
            throw ValidationException::withMessages([
                'sectionDescription' => 'A descrição pode ter até '.self::DESCRIPTION_MAX.' caracteres.',
            ]);
        }
        $this->store($report, $sectionKey, 'description', $text === '' ? null : $text, $user);
    }

    /**
     * Grava o modelo e a marcação desta secção como padrão da regional: as próximas listas
     * nascem com eles; as listas que já existem não mudam.
     */
    public function saveAsRegionalDefault(BaptismListReport $report, string $sectionKey, User $user): void
    {
        if (! self::accepts($sectionKey)) {
            throw ValidationException::withMessages(['sectionModel' => 'Secção inválida.']);
        }

        $current = self::config($report, $sectionKey);
        $after = ['model' => $current['model'], 'marking' => $current['marking']];
        $before = self::regionalConfig(self::regionalDefaults((int) $report->regional_id), $sectionKey);
        if ($before === $after) {
            return;
        }

        DB::transaction(function () use ($report, $sectionKey, $after) {
            $regional = Regional::query()->lockForUpdate()->findOrFail($report->regional_id);
            $meta = $regional->meta ?? [];
            $defaults = self::cleanDefaults($meta['baptism_list']['section_models'] ?? []);
            $defaults[$sectionKey] = $after;
            $defaults = self::cleanDefaults($defaults);

            $list = $meta['baptism_list'] ?? [];
            if ($defaults === []) {
                unset($list['section_models']);
            } else {
                $list['section_models'] = $defaults;
            }
            if ($list === []) {
                unset($meta['baptism_list']);
            } else {
                $meta['baptism_list'] = $list;
            }
            $regional->update(['meta' => $meta]);
        });

        activity()
            ->performedOn($report)
            ->causedBy($user)
            ->event('section_model_default_updated')
            ->withProperties([
                'revision' => $report->revision,
                'regional_id' => $report->regional_id,
                'section' => $sectionKey,
                'before' => $before,
                'after' => $after,
            ])
            ->log('Modelo de secção definido como padrão da regional na lista de batismos');
    }

    /**
     * Padrões da regional, só o que difere do padrão do sistema.
     *
     * @return array<string, array{model?: string, marking?: bool}>
     */
    public static function regionalDefaults(int $regionalId): array
    {
        $stored = Regional::query()->whereKey($regionalId)->value('meta');
        $stored = is_string($stored) ? json_decode($stored, true) : $stored;
        $defaults = is_array($stored) ? ($stored['baptism_list']['section_models'] ?? null) : null;

        return is_array($defaults) ? self::cleanDefaults($defaults) : [];
    }

    /**
     * @param  array<string, array{model?: string, marking?: bool}>  $regionalDefaults
     * @return array{model: string, marking: bool}
     */
    public static function regionalConfig(array $regionalDefaults, string $sectionKey): array
    {
        return [
            'model' => $regionalDefaults[$sectionKey]['model'] ?? self::defaultModel($sectionKey),
            'marking' => $regionalDefaults[$sectionKey]['marking'] ?? self::defaultMarking($sectionKey),
        ];
    }

    /**
     * @param  array<mixed>  $stored
     * @return array<string, array{model?: string, marking?: bool}>
     */
    private static function cleanDefaults(array $stored): array
    {
        return array_filter(array_map(
            fn (array $values) => array_intersect_key($values, ['model' => true, 'marking' => true]),
            self::normalize($stored),
        ));
    }

    /**
     * @return array{model: string, marking: bool, description: string|null}
     */
    public static function config(?BaptismListReport $report, string $sectionKey): array
    {
        $stored = self::overrides($report)[$sectionKey] ?? [];

        return [
            'model' => $stored['model'] ?? self::defaultModel($sectionKey),
            'marking' => $stored['marking'] ?? self::defaultMarking($sectionKey),
            'description' => $stored['description'] ?? null,
        ];
    }

    /**
     * Só o que difere do padrão, por secção.
     *
     * @return array<string, array{model?: string, marking?: bool, description?: string}>
     */
    public static function overrides(?BaptismListReport $report): array
    {
        $stored = $report?->meta['section_models'] ?? [];

        return is_array($stored) ? self::normalize($stored) : [];
    }

    /**
     * @param  array<mixed>  $stored
     * @return array<string, array{model?: string, marking?: bool, description?: string}>
     */
    private static function normalize(array $stored): array
    {
        $out = [];
        foreach ($stored as $key => $values) {
            if (! is_string($key) || ! self::accepts($key) || ! is_array($values)) {
                continue;
            }
            $clean = [];
            if (in_array($values['model'] ?? null, self::modelsFor($key), true) && $values['model'] !== self::defaultModel($key)) {
                $clean['model'] = $values['model'];
            }
            if (is_bool($values['marking'] ?? null) && $values['marking'] !== self::defaultMarking($key)) {
                $clean['marking'] = $values['marking'];
            }
            if (is_string($values['description'] ?? null) && trim($values['description']) !== '') {
                $clean['description'] = trim($values['description']);
            }
            if ($clean !== []) {
                $out[$key] = $clean;
            }
        }

        return $out;
    }

    /**
     * Texto da linha de descrição: o editado nesta lista, o do evento ou o padrão do tipo.
     *
     * @param  iterable<int, BaptismListReportItem>  $items
     */
    public static function description(?BaptismListReport $report, string $sectionKey, iterable $items): ?string
    {
        $custom = self::config($report, $sectionKey)['description'];
        if ($custom !== null) {
            return $custom;
        }

        return collect($items)->map(fn ($i) => $i->payload['audience_intro'] ?? null)->filter()->first()
            ?? BaptismListReportBuilder::DEFAULT_AUDIENCE_INTROS[$sectionKey]
            ?? null;
    }

    /**
     * Reuniões com descrição de público (RCO, RMA, RLA, RLM): eventos com textos de público
     * diferentes saem em grupos, cada um com a sua descrição, na ordem em que aparecem.
     * Um texto editado na lista vale para a secção inteira (um grupo só).
     *
     * @param  iterable<int, BaptismListReportItem>  $items
     * @return list<array{intro: string|null, items: Collection<int, BaptismListReportItem>}>
     */
    public static function audienceGroups(?BaptismListReport $report, string $sectionKey, iterable $items): array
    {
        $items = collect($items)->values();
        $single = [['intro' => self::description($report, $sectionKey, $items), 'items' => $items]];
        $config = self::config($report, $sectionKey);
        if (! in_array($sectionKey, BaptismListReportBuilder::INTRO_LIST_MEETING_SECTIONS, true)
            || $config['model'] === self::TABLE
            || $config['description'] !== null) {
            return $single;
        }

        $groups = $items
            ->groupBy(fn ($item) => trim((string) ($item->payload['audience_intro'] ?? '')))
            ->values();
        if ($groups->count() < 2) {
            return $single;
        }

        return $groups->map(fn ($group) => [
            'intro' => trim((string) ($group->first()->payload['audience_intro'] ?? '')) ?: null,
            'items' => $group->values(),
        ])->all();
    }

    /**
     * @return list<string>
     */
    public static function modelsFor(string $sectionKey): array
    {
        return [self::TEXT, ...self::MODELS];
    }

    public static function label(string $model): string
    {
        return match ($model) {
            self::TEXT => 'texto sem tabela',
            self::TABLE_DESCRIPTION => 'tabela com descrição',
            default => 'tabela sem descrição',
        };
    }

    public static function defaultModel(string $sectionKey): string
    {
        return match (true) {
            $sectionKey === BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY => self::TEXT,
            in_array($sectionKey, BaptismListReportBuilder::INTRO_LIST_MEETING_SECTIONS, true) => self::TABLE_DESCRIPTION,
            default => self::TABLE,
        };
    }

    public static function defaultMarking(string $sectionKey): bool
    {
        return BaptismListSections::isList($sectionKey);
    }

    /**
     * @return list<string>
     */
    public static function sectionKeys(?BaptismListReport $report = null): array
    {
        return array_values(array_merge(
            BaptismListReportBuilder::LIST_SECTIONS,
            BaptismListReportBuilder::INTRO_LIST_MEETING_SECTIONS,
            [BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY],
            BaptismListSections::typeKeys($report),
        ));
    }

    public static function accepts(string $sectionKey): bool
    {
        return in_array($sectionKey, self::sectionKeys(), true) || BaptismListSections::isTypeSection($sectionKey);
    }

    private function store(BaptismListReport $report, string $sectionKey, string $field, mixed $value, User $user): void
    {
        if (! self::accepts($sectionKey)) {
            throw ValidationException::withMessages(['sectionModel' => 'Secção inválida.']);
        }

        $before = self::config($report, $sectionKey)[$field];
        if ($before === $value) {
            return;
        }

        $all = self::overrides($report);
        $all[$sectionKey] = array_merge($all[$sectionKey] ?? [], [$field => $value]);

        $meta = $report->meta ?? [];
        $meta['section_models'] = self::normalize($all);
        if ($meta['section_models'] === []) {
            unset($meta['section_models']);
        }
        $report->update(['meta' => $meta]);

        activity()
            ->performedOn($report)
            ->causedBy($user)
            ->event('section_model_updated')
            ->withProperties([
                'revision' => $report->revision,
                'section' => $sectionKey,
                'field' => $field,
                'before' => $before,
                'after' => $value,
            ])
            ->log('Modelo de secção alterado na lista de batismos');
    }
}
