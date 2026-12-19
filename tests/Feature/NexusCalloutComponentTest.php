<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class NexusCalloutComponentTest extends TestCase
{
    public function test_renders_title_badge_chips_and_actions(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-nexus.callout tone="danger" title="Similaridade detectada" badge="1 de 5 verificações">
                Confira a aba Similaridade antes de liberar.
                <x-slot:chips>
                    <x-nexus.callout-chip label="IP de cadastro" value="3 clientes" />
                </x-slot:chips>
                <x-slot:actions>
                    <x-nexus.callout-action variant="ghost" href="/docs">Ver documentos</x-nexus.callout-action>
                    <x-nexus.callout-action arrow wire:click="review">Analisar</x-nexus.callout-action>
                </x-slot:actions>
            </x-nexus.callout>
        BLADE);

        $this->assertStringContainsString('nexus-callout--danger', $html);
        $this->assertStringContainsString('role="alert"', $html);
        $this->assertStringContainsString('Similaridade detectada', $html);
        $this->assertStringContainsString('1 de 5 verificações', $html);
        $this->assertStringContainsString('<strong>3 clientes</strong>', $html);
        $this->assertStringContainsString('href="/docs"', $html);
        $this->assertStringContainsString('nexus-callout-btn nexus-callout-btn--ghost', $html);
        $this->assertStringContainsString('type="button"', $html);
        $this->assertStringContainsString('wire:click="review"', $html);
    }

    public function test_unknown_tone_falls_back_to_info_status_without_optional_parts(): void
    {
        $html = Blade::render('<x-nexus.callout tone="bogus" title="Aviso">Texto</x-nexus.callout>');

        $this->assertStringContainsString('nexus-callout--info', $html);
        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringNotContainsString('nexus-callout-badge', $html);
        $this->assertStringNotContainsString('nexus-callout-chips', $html);
        $this->assertStringNotContainsString('nexus-callout-actions', $html);
    }

    public function test_escapes_title_and_chip_values(): void
    {
        $html = Blade::render(
            '<x-nexus.callout :title="$t" :badge="$t"><x-slot:chips><x-nexus.callout-chip :label="$t" :value="$t" /></x-slot:chips></x-nexus.callout>',
            ['t' => '<script>x</script>']
        );

        $this->assertStringNotContainsString('<script>x</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }
}
