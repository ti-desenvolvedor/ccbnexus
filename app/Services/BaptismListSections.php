<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\BaptismListReportItem;
use App\Models\EventType;
use App\Models\Regional;
use Illuminate\Support\Str;

/**
 * Secções da lista na ordem do boletim. A ordem é por bloco: o bloco “Reuniões Regionais” move-se
 * inteiro e cada tipo de evento sem secção própria ganha a secção tipo-{slug}, com o nome do tipo.
 * Uma lista guarda a sua cópia da ordem; sem cópia, o rascunho segue o padrão da regional e a
 * lista validada fica na ordem do código, para não mudar depois de validada.
 */
class BaptismListSections
{
    public const TYPE_PREFIX = 'tipo-';

    public static function isTypeSection(string $key): bool
    {
        return (bool) preg_match('/^tipo-[a-z0-9]+(?:-[a-z0-9]+)*$/', $key);
    }

    public static function isKnown(string $key): bool
    {
        return isset(BaptismListReportBuilder::SECTION_ORDER[$key]) || self::isTypeSection($key);
    }

    /** Tabela data / dia / hora / local / atende. */
    public static function isList(string $key): bool
    {
        return in_array($key, BaptismListReportBuilder::LIST_SECTIONS, true) || self::isTypeSection($key);
    }

    public static function forUnmappedType(?string $slug): string
    {
        $slug = Str::slug((string) $slug);
        if ($slug === '' || $slug === 'reuniao') {
            return 'reunioes';
        }
        $key = self::TYPE_PREFIX.$slug;

        return self::isTypeSection($key) ? $key : 'reunioes';
    }

    /**
     * @param  iterable<int, BaptismListReportItem>|null  $items
     */
    public static function title(string $key, ?iterable $items = null): string
    {
        if ($key === BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY) {
            return 'Reuniões Regionais';
        }
        if (isset(BaptismListReportBuilder::SECTION_TITLES[$key])) {
            return BaptismListReportBuilder::SECTION_TITLES[$key];
        }
        if (! self::isTypeSection($key)) {
            return $key;
        }
        foreach ($items ?? [] as $item) {
            $name = trim((string) ($item->payload['type_name'] ?? ''));
            if ($name !== '') {
                return $name;
            }
        }
        $slug = substr($key, strlen(self::TYPE_PREFIX));

        return self::typeNames()[$slug] ?? Str::headline($slug);
    }

    /**
     * Títulos das secções desta lista, com as secções por tipo de evento.
     *
     * @return array<string, string>
     */
    public static function titles(?BaptismListReport $report): array
    {
        $titles = BaptismListReportBuilder::SECTION_TITLES;
        $items = $report?->items ?? collect();
        foreach (self::typeKeys($report) as $key) {
            $titles[$key] = self::title($key, $items->where('section_key', $key));
        }

        return $titles;
    }

    /**
     * Ordem do código, com o bloco das reuniões regionais numa chave só.
     *
     * @return list<string>
     */
    public static function defaultBlocks(): array
    {
        $regional = BaptismListReportBuilder::regionalBlockSectionKeys();
        $blocks = [];
        foreach (array_keys(BaptismListReportBuilder::SECTION_ORDER) as $key) {
            $blocks[] = in_array($key, $regional, true) ? BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY : $key;
        }

        return array_values(array_unique($blocks));
    }

    /**
     * Blocos de topo desta lista pela ordem efetiva.
     *
     * @return list<string>
     */
    public static function blocks(?BaptismListReport $report): array
    {
        return self::merge(self::storedOrder($report), self::typeKeys($report));
    }

    /**
     * Chaves de secção pela ordem efetiva, com o bloco das reuniões regionais aberto.
     *
     * @return list<string>
     */
    public static function sectionKeys(?BaptismListReport $report): array
    {
        return self::expand(self::blocks($report));
    }

    /**
     * @param  list<string>  $blocks
     * @return list<string>
     */
    public static function expand(array $blocks): array
    {
        $keys = [];
        foreach ($blocks as $block) {
            if ($block === BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY) {
                array_push($keys, ...BaptismListReportBuilder::regionalBlockSectionKeys());

                continue;
            }
            $keys[] = $block;
        }

        return $keys;
    }

    /**
     * Ordem guardada: a cópia da lista; sem cópia, o padrão da regional (só em rascunho).
     *
     * @return list<string>
     */
    public static function storedOrder(?BaptismListReport $report): array
    {
        if (! $report) {
            return [];
        }
        $own = $report->meta['section_order'] ?? null;
        if (is_array($own)) {
            return self::clean($own);
        }
        if ($report->status !== BaptismListReport::STATUS_DRAFT) {
            return [];
        }

        return self::regionalDefault((int) $report->regional_id) ?? [];
    }

    /**
     * @return list<string>|null
     */
    public static function regionalDefault(int $regionalId): ?array
    {
        $stored = Regional::query()->whereKey($regionalId)->value('meta');
        $stored = is_string($stored) ? json_decode($stored, true) : $stored;
        $order = is_array($stored) ? ($stored['baptism_list']['section_order'] ?? null) : null;

        return is_array($order) && $order !== [] ? self::clean($order) : null;
    }

    public static function isCustom(?BaptismListReport $report): bool
    {
        return self::storedOrder($report) !== [] && self::blocks($report) !== self::merge([], self::typeKeys($report));
    }

    /**
     * Junta a ordem guardada com os blocos que faltam: os do código entram depois do bloco que os
     * precede no código; as secções por tipo entram antes das secções só de texto.
     *
     * @param  list<string>  $stored
     * @param  list<string>  $typeKeys
     * @return list<string>
     */
    public static function merge(array $stored, array $typeKeys): array
    {
        $defaults = self::defaultBlocks();
        $order = self::clean($stored);

        foreach ($defaults as $index => $key) {
            if (in_array($key, $order, true)) {
                continue;
            }
            $position = 0;
            for ($previous = $index - 1; $previous >= 0; $previous--) {
                $at = array_search($defaults[$previous], $order, true);
                if ($at !== false) {
                    $position = $at + 1;
                    break;
                }
            }
            array_splice($order, $position, 0, [$key]);
        }

        foreach ($typeKeys as $key) {
            if (in_array($key, $order, true)) {
                continue;
            }
            $textAt = array_filter(array_map(
                fn (string $text) => array_search($text, $order, true),
                BaptismListReportBuilder::TEXT_SECTIONS,
            ), fn ($at) => $at !== false);
            array_splice($order, $textAt === [] ? count($order) : min($textAt), 0, [$key]);
        }

        return $order;
    }

    /**
     * Blocos válidos, sem repetir.
     *
     * @param  array<mixed>  $keys
     * @return list<string>
     */
    public static function clean(array $keys): array
    {
        $defaults = self::defaultBlocks();

        return array_values(array_unique(array_filter(
            $keys,
            fn ($key) => is_string($key) && (in_array($key, $defaults, true) || self::isTypeSection($key)),
        )));
    }

    /**
     * Secções por tipo de evento presentes na lista, pela ordem dos tipos.
     *
     * @return list<string>
     */
    public static function typeKeys(?BaptismListReport $report): array
    {
        if (! $report) {
            return [];
        }

        $fromItems = $report->items
            ->filter(fn (BaptismListReportItem $item) => self::isTypeSection((string) $item->section_key))
            ->sortBy(fn (BaptismListReportItem $item) => [(int) ($item->payload['type_sort'] ?? 9999), (string) $item->section_key])
            ->pluck('section_key')
            ->unique()
            ->values()
            ->all();

        return array_values(array_unique([...$fromItems, ...self::addedKeys($report)]));
    }

    /**
     * Secções por tipo adicionadas à mão (aparecem mesmo sem eventos). Mesma regra da ordem:
     * a cópia da lista; sem cópia, o padrão da regional (só em rascunho).
     *
     * @return list<string>
     */
    public static function addedKeys(?BaptismListReport $report): array
    {
        if (! $report) {
            return [];
        }
        $own = $report->meta['added_sections'] ?? null;
        if (! is_array($own)) {
            $own = $report->status === BaptismListReport::STATUS_DRAFT
                ? self::regionalAdded((int) $report->regional_id)
                : [];
        }

        return array_values(array_unique(array_filter($own, fn ($key) => is_string($key) && self::isTypeSection($key))));
    }

    /**
     * @return list<string>
     */
    public static function regionalAdded(int $regionalId): array
    {
        $stored = Regional::query()->whereKey($regionalId)->value('meta');
        $stored = is_string($stored) ? json_decode($stored, true) : $stored;
        $added = is_array($stored) ? ($stored['baptism_list']['added_sections'] ?? null) : null;

        return is_array($added) ? array_values(array_filter($added, 'is_string')) : [];
    }

    /**
     * @return array<string, string>
     */
    private static function typeNames(): array
    {
        return once(fn () => EventType::query()->pluck('name', 'slug')->all());
    }
}
