<?php

namespace Tests\Unit;

use App\Support\NexusUi;
use Tests\TestCase;

class NexusUiPaletteTest extends TestCase
{
    public function test_brown_is_real_brown_not_slate_gray(): void
    {
        $this->assertSame('#794824', NexusUi::paletteSwatch('brown'));
        $this->assertSame('Marrom', NexusUi::paletteLabel('brown'));

        $this->assertSame('#475569', NexusUi::paletteSwatch('gray'));
        $this->assertSame('Cinza', NexusUi::paletteLabel('gray'));
        $this->assertNotSame(
            NexusUi::paletteSwatch('brown'),
            NexusUi::paletteSwatch('gray')
        );
    }

    public function test_new_and_pastel_palettes_are_registered(): void
    {
        $keys = NexusUi::paletteKeys();

        foreach ([
            'teal',
            'purple',
            'rose',
            'gray',
            'pastel_mint',
            'pastel_lilac',
            'pastel_peach',
            'brown',
            'yellow',
            'indigo',
            'black',
        ] as $key) {
            $this->assertContains($key, $keys);
            $this->assertNotSame($key, NexusUi::paletteLabel($key));
            $this->assertMatchesRegularExpression('/^#[0-9a-fA-F]{6}$/', NexusUi::paletteSwatch($key));
        }

        $this->assertSame('Amarelo', NexusUi::paletteLabel('yellow'));
        $this->assertSame('#eab308', NexusUi::paletteSwatch('yellow'));
        $this->assertSame('Anil', NexusUi::paletteLabel('indigo'));
        $this->assertSame('#4f46e5', NexusUi::paletteSwatch('indigo'));
        $this->assertSame('Preto', NexusUi::paletteLabel('black'));
        $this->assertSame('#0f172a', NexusUi::paletteSwatch('black'));

        $options = NexusUi::paletteSelectOptions();
        $this->assertCount(count($keys), $options);
        $this->assertSame($keys, array_column($options, 'value'));
    }

    public function test_css_brown_primary_differs_from_gray_slate(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertIsString($css);

        $this->assertMatchesRegularExpression(
            "/html\\[data-palette='brown'\\]\\s*\\{[^}]*--color-primary-600:\\s*121 72 36;/s",
            $css
        );
        $this->assertMatchesRegularExpression(
            "/html\\[data-palette='gray'\\]\\s*\\{[^}]*--color-primary-600:\\s*71 85 105;/s",
            $css
        );
        $this->assertDoesNotMatchRegularExpression(
            "/html\\[data-palette='brown'\\]\\s*\\{[^}]*--color-primary-600:\\s*71 85 105;/s",
            $css
        );
    }

    public function test_css_registers_yellow_and_indigo_rainbow_palettes(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertIsString($css);

        $this->assertMatchesRegularExpression(
            "/html\\[data-palette='yellow'\\]\\s*\\{[^}]*--color-primary-600:\\s*234 179 8;/s",
            $css
        );
        $this->assertMatchesRegularExpression(
            "/html\\[data-palette='yellow'\\] \\.bg-primary-600[^}]*color:\\s*rgb\\(15 23 42/s",
            $css
        );
        $this->assertMatchesRegularExpression(
            "/html\\[data-palette='indigo'\\]\\s*\\{[^}]*--color-primary-600:\\s*79 70 229;/s",
            $css
        );
        $this->assertMatchesRegularExpression(
            "/html\\[data-palette='black'\\]\\s*\\{[^}]*--color-primary-600:\\s*15 23 42;/s",
            $css
        );
    }

    public function test_client_store_allows_every_configured_palette(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));
        $this->assertIsString($js);

        foreach (NexusUi::paletteKeys() as $key) {
            $this->assertStringContainsString("'{$key}'", $js, "Paleta {$key} ausente no fallback JS de allowedPalettes");
        }
    }

    public function test_dark_mode_lightens_new_palette_links_and_lifts_black_ctas(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertIsString($css);

        foreach (['yellow', 'indigo', 'black'] as $key) {
            $this->assertMatchesRegularExpression(
                "/html\\.dark\\[data-palette='{$key}'\\] \\.text-primary-600/s",
                $css,
                "Paleta {$key} sem remap de link no dark"
            );
        }

        $this->assertMatchesRegularExpression(
            "/html\\.dark\\[data-palette='black'\\] \\.bg-primary-600\\s*\\{[^}]*--color-primary-500/s",
            $css
        );
    }

    public function test_feedback_uses_native_swal_style_without_sweetalert_package(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));
        $css = file_get_contents(resource_path('css/app.css'));
        $package = file_get_contents(base_path('package.json'));

        $this->assertIsString($js);
        $this->assertIsString($css);
        $this->assertIsString($package);

        $this->assertStringContainsString('createToastStore', $js);
        $this->assertStringContainsString('window.nexusToast', $js);
        $this->assertStringContainsString('nexus-swal-icon', $css);
        $this->assertStringNotContainsString('sweetalert2', strtolower($package));
        $this->assertFileExists(resource_path('views/components/nexus/toast-stack.blade.php'));
    }
}
