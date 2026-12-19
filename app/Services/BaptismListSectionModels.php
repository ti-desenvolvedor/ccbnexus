<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\BaptismListReportItem;
use App\Models\User;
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

    public const DESCRIPTION_MAX = 1000;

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
        $text = trim((string) preg_replace("/[ \t]+/", ' ', str_replace("\r\n", "\n", $text)));
        if (mb_strlen($text) > self::DESCRIPTION_MAX) {
            throw ValidationException::withMessages([
                'sectionDescription' => 'A descrição pode ter até '.self::DESCRIPTION_MAX.' caracteres.',
            ]);
        }
        $this->store($report, $sectionKey, 'description', $text === '' ? null : $text, $user);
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
