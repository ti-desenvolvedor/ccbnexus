<?php

namespace Tests\Unit;

use App\Support\NexusUi;
use Tests\TestCase;

class NexusUiPaletteDistinctnessTest extends TestCase
{
    public function test_pastel_pairs_are_not_clones_of_saturated_neighbours(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertIsString($css);

        $this->assertSame('#7c3aed', NexusUi::paletteSwatch('purple'));
        $this->assertSame('#c084fc', NexusUi::paletteSwatch('pastel_lilac'));
        $this->assertNotSame(
            NexusUi::paletteSwatch('purple'),
            NexusUi::paletteSwatch('pastel_lilac')
        );

        $this->assertSame('#c2410c', NexusUi::paletteSwatch('orange'));
        $this->assertSame('#fdba74', NexusUi::paletteSwatch('pastel_peach'));

        $this->assertSame('#0f766e', NexusUi::paletteSwatch('teal'));
        $this->assertSame('#5eead4', NexusUi::paletteSwatch('pastel_mint'));

        // Roxo saturado vs lilás lavanda.
        $this->assertMatchesRegularExpression(
            "/html\\[data-palette='purple'\\]\\s*\\{[^}]*--color-primary-600:\\s*124 58 237;/s",
            $css
        );
        $this->assertMatchesRegularExpression(
            "/html\\[data-palette='pastel_lilac'\\]\\s*\\{[^}]*--color-primary-600:\\s*192 132 252;/s",
            $css
        );

        // Laranja saturado vs pêssego claro (antes eram iguais).
        $this->assertMatchesRegularExpression(
            "/html\\[data-palette='orange'\\]\\s*\\{[^}]*--color-primary-600:\\s*234 88 12;/s",
            $css
        );
        $this->assertMatchesRegularExpression(
            "/html\\[data-palette='pastel_peach'\\]\\s*\\{[^}]*--color-primary-600:\\s*253 186 116;/s",
            $css
        );

        // Teal saturado vs menta clara.
        $this->assertMatchesRegularExpression(
            "/html\\[data-palette='teal'\\]\\s*\\{[^}]*--color-primary-600:\\s*13 148 136;/s",
            $css
        );
        $this->assertMatchesRegularExpression(
            "/html\\[data-palette='pastel_mint'\\]\\s*\\{[^}]*--color-primary-600:\\s*94 234 212;/s",
            $css
        );

        // Pastéis não devem entrar no “desce para 700” dos saturados.
        $this->assertDoesNotMatchRegularExpression(
            "/html\\[data-palette='pastel_lilac'\\] \\.bg-primary-600,\\s*\\nhtml\\[data-palette='pastel_peach'\\]/s",
            $css
        );
    }
}
