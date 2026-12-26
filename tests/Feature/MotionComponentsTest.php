<?php

namespace Tests\Feature;

use App\Livewire\Ui\MotionShowcase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\TestCase;

class MotionComponentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_motion_component_renders_with_its_alpine_behavior(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-motion.submit-check action="save" />
            <x-motion.hold-confirm action="confirmHold" />
            <x-motion.slide-confirm action="confirmSlide" />
            <x-motion.code-input action="verifyCode" :length="6" />
            <x-motion.heart action="toggleFavorite" :active="true" />
            <x-motion.grow-next href="/dashboard">Seguir</x-motion.grow-next>
            <x-motion.copy-button text="abc" />
            <x-motion.speed-dial :actions="[['label' => 'Um', 'href' => '/a'], ['label' => 'Dois', 'href' => '/b'], ['label' => 'Três', 'href' => '/c']]" />
            <x-motion.switch label="Avisos" :checked="true" />
            <x-motion.glass-button>Vidro</x-motion.glass-button>
        BLADE);

        foreach (['nxSubmitCheck', 'nxHoldConfirm', 'nxSlideConfirm', 'nxCodeInput', 'nxHeart', 'nxGrowNext', 'nxCopy', 'nxSpeedDial', 'nxGlass'] as $behavior) {
            $this->assertStringContainsString($behavior, $html);
        }
        $this->assertSame(6, substr_count($html, 'Dígito '));
        $this->assertStringContainsString('aria-pressed="true"', $html);
        $this->assertStringContainsString('role="switch"', $html);
        $this->assertStringContainsString('aria-checked="true"', $html);
        $this->assertStringContainsString('href="/dashboard"', $html);
        $this->assertSame(1, substr_count($html, 'id="nx-liquid"'));
    }

    public function test_disabled_button_explains_itself_and_drops_its_action(): void
    {
        $html = Blade::render(
            '<x-motion.disabled-reason disabled :reason="$r" wire:click="approve">Aprovar</x-motion.disabled-reason>',
            ['r' => 'Falta <b>verificar</b>'],
        );

        $this->assertStringContainsString('aria-disabled="true"', $html);
        $this->assertStringContainsString('role="tooltip"', $html);
        $this->assertStringContainsString('Falta &lt;b&gt;verificar&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('wire:click', $html);
    }

    public function test_enabled_button_keeps_its_action_without_reason(): void
    {
        $html = Blade::render('<x-motion.disabled-reason reason="x" wire:click="approve">Aprovar</x-motion.disabled-reason>');

        $this->assertStringContainsString('wire:click="approve"', $html);
        $this->assertStringNotContainsString('aria-disabled', $html);
        $this->assertStringNotContainsString('role="tooltip"', $html);
    }

    public function test_showcase_requires_login(): void
    {
        $this->get(route('ui.motion'))->assertRedirect(route('login'));
    }

    public function test_showcase_renders_for_signed_in_user(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('ui.motion'))
            ->assertOk()
            ->assertSee('Animações da interface')
            ->assertSee('Botão de vidro líquido');
    }

    public function test_showcase_actions_answer_the_animations(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(MotionShowcase::class)
            ->call('verifyCode', '0000')->assertReturned(false)
            ->call('verifyCode', MotionShowcase::DEMO_CODE)->assertReturned(true)
            ->call('toggleFavorite', true)->assertSet('favorite', true)
            ->call('confirmSlide')->assertSee('arrastando')
            ->call('save')->assertReturned(true);
    }
}
