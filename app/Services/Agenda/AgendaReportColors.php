<?php

namespace App\Services\Agenda;

/**
 * Cores de destaque que um evento pode ter no relatório da agenda.
 * O texto da legenda de cada cor fica na configuração do relatório.
 */
class AgendaReportColors
{
    /** @var array<string, array{label: string, fill: string}> */
    public const COLORS = [
        'blue' => ['label' => 'Azul', 'fill' => '#1d4ed8'],
        'wine' => ['label' => 'Vinho', 'fill' => '#9f1239'],
        'purple' => ['label' => 'Roxo', 'fill' => '#6d28d9'],
    ];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::COLORS);
    }

    public static function normalize(mixed $value): ?string
    {
        return is_string($value) && isset(self::COLORS[$value]) ? $value : null;
    }

    public static function defaultLegend(string $key): string
    {
        return 'Evento em destaque ('.mb_strtolower(self::COLORS[$key]['label'] ?? $key).')';
    }
}
