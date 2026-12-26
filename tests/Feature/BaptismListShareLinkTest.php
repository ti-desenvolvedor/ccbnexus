<?php

namespace Tests\Feature;

use App\Livewire\Secretaria\BaptismListReportPage;
use App\Models\BaptismListReport;
use App\Models\BaptismListShareLink;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\User;
use App\Services\BaptismListReportBuilder;
use App\Services\BaptismListShareLinks;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class BaptismListShareLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-01 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_maintainer_creates_preview_link_and_public_page_is_view_only(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSee('Compartilhar para revisão')
            ->call('createShareLink', BaptismListShareLink::KIND_PREVIEW)
            ->assertHasNoErrors();

        $link = BaptismListShareLink::query()->sole();
        $this->assertSame(BaptismListShareLink::KIND_PREVIEW, $link->kind);
        $this->assertSame(64, strlen($link->getRawOriginal('token_hash')));
        $this->assertNotSame($link->token, $link->getRawOriginal('token'));
        $this->assertTrue($link->expires_at->between(now()->addDays(7)->subMinute(), now()->addDays(7)->addMinute()));

        auth()->logout();
        $response = $this->get($link->url());

        $response->assertOk()
            ->assertSee('Batismo A')
            ->assertSee('Prévia para revisão')
            ->assertSee('PRÉVIA — NÃO OFICIAL', false)
            ->assertSee('id="shared-print"', false)
            ->assertSee('"Gráficos de segundo plano". */'."\n".'            -webkit-print-color-adjust: exact;', false)
            ->assertSee(route('baptism-list.shared.font', [$link->token, 'LiberationSansNarrow-Regular.ttf']), false)
            ->assertDontSee(route('secretaria.baptism-list.pdf', $report), false)
            ->assertDontSee(route('secretaria.baptism-list.font', 'LiberationSansNarrow-Regular.ttf'), false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeaderMissing('Content-Disposition');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString("default-src 'none'", (string) $response->headers->get('Content-Security-Policy'));

        $this->get($link->url())->assertOk();
        $this->assertSame(2, $link->fresh()->views_count);
        $this->assertDatabaseHas('activity_log', ['event' => 'share_link_created', 'subject_id' => $report->id]);
        $this->assertSame(1, \DB::table('activity_log')->where('event', 'share_link_viewed')->count());
    }

    public function test_creating_again_reuses_the_active_link(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $links = app(BaptismListShareLinks::class);

        $first = $links->create($report, $user, BaptismListShareLink::KIND_PREVIEW, $regional->id);
        $second = $links->create($report, $user, BaptismListShareLink::KIND_PREVIEW, $regional->id);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, BaptismListShareLink::query()->count());
    }

    public function test_preview_link_follows_the_newest_revision(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $link = app(BaptismListShareLinks::class)->create($report, $user, BaptismListShareLink::KIND_PREVIEW, $regional->id);

        $first = sprintf('R%02d', $report->revision);
        $this->get($link->url())->assertOk()->assertSee($first);

        $newer = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user, true);
        $this->assertSame($report->revision + 1, $newer->revision);

        $this->get($link->url())->assertOk()->assertSee(sprintf('R%02d', $newer->revision))->assertDontSee($first);
    }

    public function test_approved_link_requires_an_approved_revision_and_ignores_newer_drafts(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $links = app(BaptismListShareLinks::class);

        try {
            $links->create($report, $user, BaptismListShareLink::KIND_APPROVED, $regional->id);
            $this->fail('Link de versão aprovada criado sem aprovação.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('shareLink', $e->errors());
        }

        $this->approve($report, $user);
        $link = $links->create($report->fresh(), $user, BaptismListShareLink::KIND_APPROVED, $regional->id);

        $newer = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user, true);

        $this->get($link->url())
            ->assertOk()
            ->assertSee(sprintf('R%02d', $report->revision))
            ->assertDontSee(sprintf('R%02d', $newer->revision))
            ->assertSee('APROVADA EM', false)
            ->assertDontSee('PRÉVIA — NÃO OFICIAL', false);

        $report->update(['status' => BaptismListReport::STATUS_DRAFT]);
        $this->get($link->url())->assertNotFound()->assertSee('Sem versão aprovada no momento');
    }

    public function test_approved_link_has_its_own_address_and_prints_without_watermark(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $this->approve($report, $user);
        $links = app(BaptismListShareLinks::class);
        $approved = $links->create($report->fresh(), $user, BaptismListShareLink::KIND_APPROVED, $regional->id);
        $preview = $links->create($report->fresh(), $user, BaptismListShareLink::KIND_PREVIEW, $regional->id);

        $this->assertSame(url('/lista/aprovada/'.$approved->token), $approved->url());
        $this->assertSame(url('/lista/revisao/'.$preview->token), $preview->url());

        $this->get('/lista/revisao/'.$approved->token)->assertRedirect($approved->url());
        $this->get('/lista/aprovada/'.$preview->token)->assertRedirect($preview->url());
        $this->get('/lista/aprovada/'.str_repeat('b', 48))->assertNotFound()->assertSee('link da versão aprovada');

        $printCss = function (string $html): string {
            $start = strrpos($html, '@media print');

            return $start === false ? '' : substr($html, $start, strpos($html, '</style>', $start) - $start);
        };
        $hideOnPaper = '.sheet-page::after { content: none !important; display: none !important; }';
        $approvedPage = $this->get($approved->url())->assertOk()->assertSee('APROVADA EM', false)->getContent();
        $this->assertStringContainsString($hideOnPaper, $printCss($approvedPage));

        app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user, true);
        $previewPage = $this->get($preview->url())->assertOk()->assertSee('PRÉVIA — NÃO OFICIAL', false)->getContent();
        $this->assertStringContainsString('size: A4', $printCss($previewPage));
        $this->assertStringNotContainsString($hideOnPaper, $printCss($previewPage));

        $this->get(route('baptism-list.shared.login', $approved->token))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('baptism-list.shared.login', $approved->token))->assertRedirect($approved->url());
    }

    public function test_revoked_expired_and_unknown_links_are_not_found(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $links = app(BaptismListShareLinks::class);
        $link = $links->create($report, $user, BaptismListShareLink::KIND_PREVIEW, $regional->id);
        $url = $link->url();
        $font = route('baptism-list.shared.font', [$link->token, 'LiberationSansNarrow-Bold.ttf']);

        $this->get($font)->assertOk()->assertHeader('Content-Type', 'font/ttf');

        $links->revoke($report, $link->id, $user, $regional->id);
        $this->get($url)->assertNotFound()->assertSee('Link indisponível')->assertDontSee('Batismo A');
        $this->get($font)->assertNotFound();
        $this->assertDatabaseHas('activity_log', ['event' => 'share_link_revoked']);

        $expired = $links->create($report, $user, BaptismListShareLink::KIND_PREVIEW, $regional->id);
        $this->travel(7)->days();
        $this->travel(1)->minutes();
        $this->get($expired->url())->assertNotFound();

        $this->get('/lista/revisao/'.str_repeat('a', 48))->assertNotFound();
        $this->get('/lista/revisao/curto')->assertNotFound();
    }

    public function test_approved_link_lasts_15_or_30_days_and_preview_stays_at_seven(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $this->approve($report, $user);
        session(['nexus.active_regional_id' => $regional->id]);
        $near = fn (BaptismListShareLink $link, int $days) => $link->expires_at->between(now()->addDays($days)->subMinute(), now()->addDays($days)->addMinute());

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSee('Gerar link por 15 dias')
            ->assertSee('Gerar link por 30 dias')
            ->call('createShareLink', BaptismListShareLink::KIND_APPROVED, 15)
            ->assertHasNoErrors();
        $approved = BaptismListShareLink::query()->where('kind', BaptismListShareLink::KIND_APPROVED)->firstOrFail();
        $this->assertTrue($near($approved, 15));
        $this->assertDatabaseHas('activity_log', ['event' => 'share_link_created', 'properties->valid_days' => 15]);

        $links = app(BaptismListShareLinks::class);
        $this->travel(14)->days();
        $links->renew($report->fresh(), $approved->id, $user, $regional->id, 30);
        $this->assertTrue($near($approved->fresh(), 30));
        $this->travel(29)->days();
        $this->get($approved->url())->assertOk();

        $preview = $links->create($report->fresh(), $user, BaptismListShareLink::KIND_PREVIEW, $regional->id, 30);
        $this->assertTrue($near($preview, 7));

        try {
            $links->renew($report->fresh(), $approved->id, $user, $regional->id, 365);
            $this->fail('Prazo fora de 15 ou 30 dias foi aceito.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('shareLink', $e->errors());
        }
        $this->assertTrue($near($approved->fresh(), 1));
    }

    public function test_renew_extends_validity_by_seven_days(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $links = app(BaptismListShareLinks::class);
        $link = $links->create($report, $user, BaptismListShareLink::KIND_PREVIEW, $regional->id);

        $this->travel(5)->days();
        $links->renew($report, $link->id, $user, $regional->id);

        $this->assertTrue($link->fresh()->expires_at->greaterThan(now()->addDays(6)));
        $this->travel(3)->days();
        $this->get($link->url())->assertOk();
    }

    public function test_report_viewer_without_secretaria_write_cannot_share(): void
    {
        [$regional, , $report] = $this->bulletin();
        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo('visualizar_relatorios');
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($viewer)->test(BaptismListReportPage::class)
            ->assertDontSee('Compartilhar para revisão')
            ->call('createShareLink', BaptismListShareLink::KIND_PREVIEW)
            ->assertForbidden();

        $this->expectException(AuthorizationException::class);
        app(BaptismListShareLinks::class)->create($report, $viewer, BaptismListShareLink::KIND_PREVIEW, $regional->id);
    }

    public function test_link_from_one_list_cannot_be_revoked_through_another_regional(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $link = app(BaptismListShareLinks::class)->create($report, $user, BaptismListShareLink::KIND_PREVIEW, $regional->id);

        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $otherUser = User::factory()->create(['regional_id' => $other->id]);
        $otherUser->givePermissionTo(['editar_evento', 'visualizar_relatorios']);
        $otherReport = BaptismListReport::query()->create([
            'regional_id' => $other->id,
            'issue_date' => '2026-10-15',
            'period_start' => '2026-10-15',
            'period_end' => '2026-11-15',
            'revision' => 1,
            'status' => BaptismListReport::STATUS_DRAFT,
        ]);

        try {
            app(BaptismListShareLinks::class)->revoke($otherReport, $link->id, $otherUser, $other->id);
            $this->fail('Revogou link de outra regional.');
        } catch (AuthorizationException) {
            $this->assertNull($link->fresh()->revoked_at);
        }
    }

    public function test_guest_gets_login_shortcut_that_returns_to_the_list(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $link = app(BaptismListShareLinks::class)->create($report, $user, BaptismListShareLink::KIND_PREVIEW, $regional->id);
        $login = route('baptism-list.shared.login', $link->token);

        $this->get($link->url())
            ->assertOk()
            ->assertSee('Entrar para conferir')
            ->assertSee($login, false)
            ->assertDontSee('Marcar como conferido')
            ->assertSee('Visitante · IP 127.0.0.1', false)
            ->assertSee("key === 'printscreen'", false)
            ->assertSee('.shared-shielded .sheet-page', false)
            ->assertSee('Todos os direitos reservados.')
            ->assertSee('href="https://tinexus.com.br"', false)
            ->assertSee('Thomas Gonçalves');
        $this->get($login)->assertRedirect(route('login'));
        $this->assertSame($login, session('url.intended'));

        $this->actingAs($user)->get($login)->assertRedirect($link->url());
        $this->post(route('baptism-list.shared.check', $link->token), ['report' => $report->id])->assertRedirect();
        auth()->logout();
        $this->post(route('baptism-list.shared.check', $link->token), ['report' => $report->id])->assertRedirect(route('login'));
    }

    public function test_livewire_navigation_gets_a_full_page_load(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $link = app(BaptismListShareLinks::class)->create($report, $user, BaptismListShareLink::KIND_PREVIEW, $regional->id);

        $response = $this->get($link->url(), ['X-Livewire-Navigate' => '']);

        $response->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $this->assertSame('', $response->getContent());
        $this->assertSame(0, $link->fresh()->views_count);
    }

    public function test_logged_in_verifier_checks_and_maintainer_approves_from_the_link(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $link = app(BaptismListShareLinks::class)->create($report, $user, BaptismListShareLink::KIND_PREVIEW, $regional->id);
        $verifier = User::factory()->create(['regional_id' => $regional->id, 'name' => 'Maria Conferente', 'email' => 'maria.conferente@example.com']);
        $verifier->givePermissionTo('visualizar_relatorios');

        $this->actingAs($verifier)->get($link->url())
            ->assertOk()
            ->assertSee('Marcar como conferido')
            ->assertDontSee('Aprovar publicação')
            ->assertDontSee('Entrar para conferir')
            ->assertSee('Maria Conferente · maria.conferente@example.com', false)
            ->assertDontSee('Visitante · IP', false);

        $this->post(route('baptism-list.shared.check', $link->token), ['report' => $report->id])
            ->assertRedirect($link->url())
            ->assertSessionHas('shared_status');
        $this->assertDatabaseHas('baptism_list_report_checks', ['baptism_list_report_id' => $report->id, 'user_id' => $verifier->id]);
        $this->get($link->url())->assertSee('Conferido por você')->assertSee('1 conferência')->assertDontSee('Marcar como conferido');

        $this->post(route('baptism-list.shared.approve', $link->token), ['report' => $report->id])->assertForbidden();

        $this->actingAs($user)->get($link->url())
            ->assertSee('Marcar como conferido')
            ->assertSee('Aprovar publicação')
            ->assertSee('<dialog id="shared-dialog-check"', false)
            ->assertSee('<dialog id="shared-dialog-approve"', false)
            ->assertSee('data-open-dialog="shared-dialog-approve"', false)
            ->assertSee('id="shared-zoom-fit"', false)
            ->assertDontSee('window.confirm', false);
        $this->post(route('baptism-list.shared.approve', $link->token), ['report' => $report->id])->assertRedirect($link->url());

        $this->assertSame(BaptismListReport::STATUS_READY, $report->fresh()->status);
        $this->assertSame($user->id, $report->fresh()->meta['publication']['approved_by']);
        $this->get($link->url())
            ->assertSee('Publicação aprovada.')
            ->assertSee('APROVADA EM', false)
            ->assertSee('Reportar ajuste')
            ->assertDontSee('Marcar como conferido')
            ->assertDontSee('Aprovar publicação');
    }

    public function test_review_from_link_rejects_a_stale_revision_and_other_regionals(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $link = app(BaptismListShareLinks::class)->create($report, $user, BaptismListShareLink::KIND_PREVIEW, $regional->id);
        $newer = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user, true);

        $this->actingAs($user)
            ->post(route('baptism-list.shared.check', $link->token), ['report' => $report->id])
            ->assertRedirect($link->url())
            ->assertSessionHasErrors('review');
        $this->assertDatabaseCount('baptism_list_report_checks', 0);

        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $outsider = User::factory()->create(['regional_id' => $other->id]);
        $outsider->givePermissionTo(['editar_evento', 'visualizar_relatorios']);

        $this->actingAs($outsider)->get($link->url())
            ->assertOk()
            ->assertSee('id="shared-annotate-toggle"', false)
            ->assertDontSee('Marcar como conferido')
            ->assertDontSee('<dialog id="shared-dialog-check"', false)
            ->assertDontSee('Aprovar publicação');
        $this->post(route('baptism-list.shared.check', $link->token), ['report' => $newer->id])->assertForbidden();
        $this->post(route('baptism-list.shared.approve', $link->token), ['report' => $newer->id])->assertForbidden();
        $this->assertDatabaseCount('baptism_list_report_checks', 0);
    }

    private function approve(BaptismListReport $report, User $user): void
    {
        $report->update([
            'status' => BaptismListReport::STATUS_READY,
            'meta' => array_merge($report->meta ?? [], [
                'publication' => ['approved_by' => $user->id, 'approved_at' => now()->toIso8601String()],
            ]),
        ]);
    }

    /**
     * @return array{0: Regional, 1: User, 2: BaptismListReport}
     */
    private function bulletin(): array
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CcbReferenceDataSeeder::class);

        $regional = Regional::query()->create(['name' => 'Regional Teste', 'slug' => 'regional-teste-'.uniqid(), 'is_active' => true]);
        $user = User::factory()->create(['regional_id' => $regional->id]);
        $user->givePermissionTo(['editar_evento', 'visualizar_relatorios']);

        Event::query()->create([
            'regional_id' => $regional->id,
            'title' => 'Batismo A',
            'event_type_id' => EventType::query()->where('slug', 'batismo')->value('id'),
            'starts_at' => Carbon::parse('2026-10-20 18:30:00'),
            'ends_at' => Carbon::parse('2026-10-20 20:30:00'),
            'status' => 'published',
            'include_on_baptism_list' => true,
            'created_by' => $user->id,
        ]);

        $report = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user);

        return [$regional, $user, $report->load(['items', 'regional'])];
    }
}
