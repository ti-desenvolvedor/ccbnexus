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
        ] as $key) {
            $this->assertContains($key, $keys);
            $this->assertNotSame($key, NexusUi::paletteLabel($key));
            $this->assertMatchesRegularExpression('/^#[0-9a-fA-F]{6}$/', NexusUi::paletteSwatch($key));
        }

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
}
