<?php

namespace Tests\Feature;

use App\Models\BaptismListReport;
use App\Models\BaptismListReportItem;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\User;
use App\Services\BaptismListDocumentBlocks;
use App\Services\BaptismListPageBreaks;
use App\Services\BaptismListReportBuilder;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BaptismListHighlightPdfTest extends TestCase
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

    public function test_highlight_pdf_downloads_for_regional_viewer(): void
    {
        [$regional, , $report] = $this->bulletin();
        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo('visualizar_relatorios');

        $response = $this->actingAs($viewer)
            ->get(route('secretaria.baptism-list.pdf', [$report, 'modelo' => 'destaque']));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('-destaque.pdf', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_highlight_pdf_is_refused_outside_regional_and_without_permission(): void
    {
        [, , $report] = $this->bulletin();
        $url = route('secretaria.baptism-list.pdf', [$report, 'modelo' => 'destaque']);

        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $outsider = User::factory()->create(['regional_id' => $other->id]);
        $outsider->givePermissionTo('visualizar_relatorios');
        $this->actingAs($outsider)->get($url)->assertForbidden();

        $plain = User::factory()->create(['regional_id' => $report->regional_id]);
        $this->actingAs($plain)->get($url)->assertForbidden();
    }

    public function test_highlight_layout_shows_events_notices_and_honours_page_break(): void
    {
        [, , $report] = $this->bulletin();
        BaptismListReportItem::query()->create([
            'baptism_list_report_id' => $report->id,
            'section_key' => 'avisos',
            'sort_order' => 900,
            'is_visible' => true,
            'source_type' => 'notice',
            'payload' => ['title' => 'Aviso de teste', 'body' => 'Corpo do aviso de teste.'],
        ]);

        $html = $this->render($report->fresh(['items', 'regional']));

        $this->assertStringContainsString('<h1>Lista de Batismos e Diversos', $html);
        $this->assertStringContainsString('<div class="tone-navy">', $html);
        $this->assertStringContainsString('<div class="tone-plum">', $html);
        $this->assertStringContainsString('Provisória · em confirmação', $html);
        $this->assertStringContainsString('<h2>Batismos</h2>', $html);
        $this->assertStringContainsString('<div class="tile-day">20</div>', $html);
        $this->assertStringContainsString('<div class="tile-mon">OUT</div>', $html);
        $this->assertStringContainsString('Libras</span>', $html);
        $this->assertStringContainsString('<h2>Avisos</h2>', $html);
        $this->assertStringContainsString('Aviso de teste', $html);
        $this->assertStringNotContainsString('page-break-before: always', $html);
        $this->assertStringNotContainsString('<div class="month">', $html);

        Event::query()->create([
            'regional_id' => $report->regional_id,
            'title' => 'Batismo novembro',
            'event_type_id' => EventType::query()->where('slug', 'batismo')->value('id'),
            'starts_at' => Carbon::parse('2026-11-07 18:30:00'),
            'ends_at' => Carbon::parse('2026-11-07 20:30:00'),
            'status' => 'published',
            'include_on_baptism_list' => true,
            'created_by' => $report->generated_by,
        ]);
        $synced = app(BaptismListReportBuilder::class)->generateOrSync($report->regional_id, Carbon::parse('2026-10-15'), User::query()->findOrFail($report->generated_by));
        $html = $this->render($synced->fresh(['items', 'regional']));
        $this->assertSame(2, substr_count($html, '<div class="month">'));
        $this->assertLessThan(strpos($html, '<div class="month">Novembro</div>'), strpos($html, '<div class="month">Outubro</div>'));

        app(BaptismListPageBreaks::class)->set($report, 'ensaios', BaptismListPageBreaks::PAGE);
        $html = $this->render($report->fresh(['items', 'regional']));
        $breakAt = strpos($html, 'page-break-before: always');
        $this->assertNotFalse($breakAt);
        $this->assertGreaterThan(strpos($html, '<h2>Batismos</h2>'), $breakAt);
        $this->assertLessThan(strpos($html, '<h2>Ensaios Regionais</h2>'), $breakAt);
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

        foreach (['batismo' => '2026-10-20 18:30:00', 'ensaio-regional' => '2026-10-25 09:00:00'] as $type => $at) {
            Event::query()->create([
                'regional_id' => $regional->id,
                'title' => 'Evento '.$type,
                'event_type_id' => EventType::query()->where('slug', $type)->value('id'),
                'starts_at' => Carbon::parse($at),
                'ends_at' => Carbon::parse($at)->addHours(2),
                'status' => 'published',
                'include_on_baptism_list' => true,
                'has_libras' => $type === 'batismo',
                'created_by' => $user->id,
            ]);
        }

        $report = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user);

        return [$regional, $user, $report->load(['items', 'regional'])];
    }

    private function render(BaptismListReport $report): string
    {
        return view('reports.baptism-list.pdf-destaque', [
            'report' => $report,
            'sections' => BaptismListDocumentBlocks::orderedSections($report),
        ])->render();
    }
}
