<?php

namespace App\Support;

final class NexusUi
{
    /**
     * @return list<string>
     */
    public static function paletteKeys(): array
    {
        return array_values(config('nexus.ui.palettes', ['blue']));
    }

    /**
     * @return array<string, array{label: string, swatch: string}>
     */
    public static function paletteMeta(): array
    {
        return (array) config('nexus.ui.palette_meta', []);
    }

    public static function paletteLabel(string $key): string
    {
        $meta = self::paletteMeta();

        return (string) ($meta[$key]['label'] ?? $key);
    }

    public static function paletteSwatch(string $key): string
    {
        $meta = self::paletteMeta();

        return (string) ($meta[$key]['swatch'] ?? '#64748b');
    }

    /**
     * Options for searchable-select / menus.
     *
     * @return list<array{value: string, label: string, swatch: string}>
     */
    public static function paletteSelectOptions(): array
    {
        $out = [];
        foreach (self::paletteKeys() as $key) {
            $out[] = [
                'value' => $key,
                'label' => __(self::paletteLabel($key)),
                'swatch' => self::paletteSwatch($key),
            ];
        }

        return $out;
    }
}
