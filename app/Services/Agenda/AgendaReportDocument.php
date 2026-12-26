<?php

namespace App\Services\Agenda;

/**
 * Aplica a configuração do relatório ao caderno composto pelo AgendaYearBook:
 * tira páginas desligadas, renumera e refaz o índice com as páginas novas.
 */
class AgendaReportDocument
{
    /**
     * @param  array<string, mixed>  $document
     * @param  array{title: string, pages: array<string, bool>, holidays: bool, legend: bool, color_labels?: array<string, string>}  $settings
     * @return array<string, mixed>
     */
    public function apply(array $document, array $settings): array
    {
        $kindToSetting = [
            'cover' => 'cover',
            'index' => 'index',
            'listing' => 'listing',
            'notes' => 'notes',
            'end-cover' => 'end_cover',
        ];

        $pages = [];
        foreach ($document['pages'] as $page) {
            $setting = $kindToSetting[$page['kind']] ?? null;
            if ($setting !== null && ! ($settings['pages'][$setting] ?? true)) {
                continue;
            }

            if ($page['kind'] === 'month') {
                if (! $settings['holidays']) {
                    $page['calendar'] = array_map(
                        fn (array $week): array => array_map(fn (array $day): array => ['holiday' => false] + $day, $week),
                        $page['calendar'],
                    );
                    $page['hasHoliday'] = false;
                }
                $page['showLegend'] = $settings['legend'];
            }

            $page['number'] = count($pages) + 1;
            $pages[] = $page;
        }

        $firstPage = [];
        foreach ($pages as $page) {
            $key = match ($page['kind']) {
                'listing' => 'Listagem geral',
                'notes' => 'Anotações',
                'month' => $page['name'],
                default => null,
            };
            if ($key !== null && ! isset($firstPage[$key])) {
                $firstPage[$key] = $page['number'];
            }
        }

        foreach ($pages as &$page) {
            if ($page['kind'] !== 'index') {
                continue;
            }
            $entries = [];
            foreach ($page['entries'] as $entry) {
                if (! isset($firstPage[$entry['label']])) {
                    continue;
                }
                $entry['page'] = $firstPage[$entry['label']];
                $entries[] = $entry;
            }
            $page['entries'] = $entries;
        }
        unset($page);

        $document['pages'] = $pages;
        $document['title'] = $settings['title'];
        $document['colorLegends'] = [];
        foreach (AgendaReportColors::keys() as $key) {
            $label = (string) ($settings['color_labels'][$key] ?? '');
            $document['colorLegends'][$key] = $label !== '' ? $label : AgendaReportColors::defaultLegend($key);
        }

        return $document;
    }
}
