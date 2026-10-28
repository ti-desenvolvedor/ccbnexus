<?php

namespace Tests\Feature;

use App\Livewire\Shell\PinnedPagesToggle;
use App\Models\User;
use App\Services\Shell\PinnedPageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class PinnedPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_toggle_pins_and_unpins_a_page(): void
    {
        $user = User::factory()->create();

        $service = app(PinnedPageService::class);

        $pinned = $service->toggle($user, 'dashboard', 'Painel', '/dashboard');
        $this->assertTrue($pinned['pinned']);
        $this->assertCount(1, $pinned['pages']);
        $this->assertSame('dashboard', $pinned['pages'][0]['route']);
        $this->assertSame('/dashboard', $user->fresh()->pinnedPages()[0]['url']);

        $unpinned = $service->toggle($user->fresh(), 'dashboard', 'Painel', '/dashboard');
        $this->assertFalse($unpinned['pinned']);
        $this->assertSame([], $user->fresh()->pinnedPages());
    }

    public function test_pins_are_capped_at_eight(): void
    {
        $user = User::factory()->create();
        $service = app(PinnedPageService::class);

        for ($i = 1; $i <= 9; $i++) {
            $service->toggle($user->fresh(), "route-{$i}", "Label {$i}", "/page-{$i}");
        }

        $pages = $user->fresh()->pinnedPages();
        $this->assertCount(8, $pages);
        $this->assertSame('route-9', $pages[0]['route']);
        $this->assertSame('route-2', $pages[7]['route']);
    }

    public function test_external_url_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        app(PinnedPageService::class)->toggle($user, 'evil', 'Evil', 'https://evil.example/phish');
    }

    public function test_protocol_relative_and_javascript_urls_are_rejected(): void
    {
        $user = User::factory()->create();
        $service = app(PinnedPageService::class);

        foreach (['//evil.example/x', 'javascript:alert(1)', 'data:text/html,hi', ''] as $bad) {
            try {
                $service->toggle($user->fresh(), 'bad', 'Bad', $bad);
                $this->fail('Expected InvalidArgumentException for '.$bad);
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }

        $this->assertSame([], $user->fresh()->pinnedPages());
    }

    public function test_html_in_label_is_stored_as_plain_text_not_executed_server_side(): void
    {
        $user = User::factory()->create();
        $label = '<img src=x onerror=alert(1)>Painel';

        app(PinnedPageService::class)->toggle($user, 'dashboard', $label, '/dashboard');

        $stored = $user->fresh()->pinnedPages()[0]['label'];
        $this->assertSame($label, $stored);
        $this->assertStringStartsWith('/', $user->fresh()->pinnedPages()[0]['url']);
    }

    public function test_livewire_toggle_persists_for_authenticated_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(PinnedPagesToggle::class)
            ->dispatch('nexus-toggle-pinned-page', route: 'dashboard', label: 'Painel', url: '/dashboard');

        $this->assertCount(1, $user->fresh()->pinnedPages());
        $this->assertSame('dashboard', $user->fresh()->pinnedPages()[0]['route']);
    }

    public function test_user_a_does_not_see_user_b_pins(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();

        app(PinnedPageService::class)->toggle($a, 'dashboard', 'Painel', '/dashboard');

        $this->assertCount(1, $a->fresh()->pinnedPages());
        $this->assertSame([], $b->fresh()->pinnedPages());
    }
}
