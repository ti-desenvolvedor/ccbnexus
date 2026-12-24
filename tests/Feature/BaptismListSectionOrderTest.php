<?php

namespace Tests\Feature;

use App\Livewire\Secretaria\BaptismListReportPage;
use App\Models\BaptismListReport;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\User;
use App\Services\BaptismListDocumentBlocks;
use App\Services\BaptismListDocxExporter;
use App\Services\BaptismListPdfAdjustments;
use App\Services\BaptismListReportBuilder;
use App\Services\BaptismListSections;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;
use ZipArchive;

class BaptismListSectionOrderTest extends TestCase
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

    public function test_event_type_without_own_section_gets_a_table_section_with_its_name(): void
    {
        [, , $report] = $this->bulletin();

        $this->assertSame(['tipo-treinamento'], $report->items->where('source_type', 'event')->pluck('section_key')->unique()->diff(['batismos', 'rma'])->values()->all());
        $keys = BaptismListSections::sectionKeys($report);
        $this->assertLessThan(array_search('coletas-especiais', $keys, true), array_search('tipo-treinamento', $keys, true));
        $this->assertGreaterThan(array_search('santa-ceia', $keys, true), array_search('tipo-treinamento', $keys, true));

        $block = collect(BaptismListDocumentBlocks::build($report, BaptismListDocumentBlocks::orderedSections($report)))
            ->firstWhere('section', 'tipo-treinamento');
        $this->assertSame('list', $block['type']);
        $this->assertSame('Treinamento', $block['title']);
        $this->assertTrue($block['marking']);
        $this->assertStringContainsString('<h2 class="section">Treinamento</h2>', $block['html']);

        $pdf = $this->pdf($report);
        $this->assertStringNotContainsString('<h3 class="group">Reuniões Regionais', $pdf);
        $this->assertStringContainsString('Treinamento', $this->docxXml($report));
    }

    public function test_type_section_accepts_marking_and_layout_like_other_tables(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSee('Treinamento')
            ->call('setSectionMarking', 'tipo-treinamento', false)
            ->assertHasNoErrors()
            ->assertDispatched('nexus-toast', message: 'Treinamento: coluna de marcação oculta.', tone: 'success');

        $block = collect(BaptismListDocumentBlocks::build($report->fresh(['items', 'regional']), BaptismListDocumentBlocks::orderedSections($report->fresh(['items', 'regional']))))
            ->firstWhere('section', 'tipo-treinamento');
        $this->assertStringContainsString('<td class="loc-wide">', $block['html']);
        $this->assertContains('Treinamento: sem marcação', BaptismListPdfAdjustments::summary($report->fresh(['items', 'regional'])));
    }

    public function test_maintainer_reorders_sections_and_pdf_word_and_regional_follow(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSeeHtml('x-sort="$wire.sortSections($item, $position)"')
            ->assertSeeHtml('aria-label="Subir Batismos"')
            ->call('sortSections', 'rma', 0)
            ->assertHasNoErrors()
            ->assertDispatched('nexus-toast', message: 'Reunião do Ministério e Administração - RMA: nova posição salva.', tone: 'success')
            ->assertSee('Voltar à ordem padrão')
            ->assertSee('Ordem das secções personalizada');

        $report = $report->fresh(['items', 'regional']);
        $blocks = BaptismListSections::blocks($report);
        $this->assertSame(['rma', 'batismos'], array_slice($blocks, 0, 2));
        $this->assertSame($blocks, $report->meta['section_order']);
        $this->assertSame($blocks, BaptismListSections::regionalDefault($regional->id));

        $pdf = $this->pdf($report);
        $this->assertLessThan(strpos($pdf, '<h2 class="section">Batismos</h2>'), strpos($pdf, '<p class="meeting-title">RMA</p>'));
        $xml = $this->docxXml($report);
        $this->assertLessThan(strpos($xml, '>Batismos<'), strpos($xml, '>RMA<'));

        $activity = Activity::query()->where('event', 'baptism_list_section_order_updated')->where('subject_id', $report->id)->first();
        $this->assertNotNull($activity);
        $this->assertSame('batismos', $activity->properties['before'][0]);
        $this->assertSame('rma', $activity->properties['after'][0]);
    }

    public function test_arrows_swap_with_the_neighbour_shown_on_screen(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);
        $before = BaptismListSections::blocks($report);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('moveSection', 'batismos', 'down')
            ->assertDispatched('nexus-toast', message: 'Batismos: desceu uma posição.', tone: 'success')
            ->call('moveSection', 'batismos', 'up')
            ->call('moveSection', 'batismos', 'up');

        $this->assertSame($before, BaptismListSections::blocks($report->fresh(['items'])));

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('moveSection', 'avisos', 'down')
            ->call('moveSection', 'tipo-treinamento', 'up');
        $after = BaptismListSections::blocks($report->fresh(['items']));
        $this->assertSame('avisos', end($after));
        $this->assertSame(array_search('santa-ceia', $before, true), array_search('tipo-treinamento', $after, true));
    }

    public function test_validated_list_keeps_its_order_and_next_lists_follow_the_regional(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::actingAs($user)->test(BaptismListReportPage::class)->call('sortSections', 'rma', 0);
        $report->refresh()->update(['status' => BaptismListReport::STATUS_READY]);
        $validated = BaptismListSections::blocks($report->fresh(['items']));

        $next = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-11-15'), $user)->load(['items', 'regional']);
        $this->assertSame('rma', BaptismListSections::blocks($next)[0]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSet('reportId', $next->id)
            ->call('sortSections', 'avisos', 0);

        $this->assertSame('avisos', BaptismListSections::regionalDefault($regional->id)[0]);
        $this->assertSame($validated, BaptismListSections::blocks($report->fresh(['items'])));

        $legacy = BaptismListReport::query()->create([
            'regional_id' => $regional->id,
            'issue_date' => Carbon::parse('2026-09-15'),
            'period_start' => Carbon::parse('2026-09-15'),
            'period_end' => Carbon::parse('2026-11-30'),
            'revision' => 0,
            'status' => BaptismListReport::STATUS_READY,
            'meta' => [],
        ]);
        $this->assertSame(BaptismListSections::defaultBlocks(), BaptismListSections::blocks($legacy->load('items')));

        $revision = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user, true);
        $this->assertSame('avisos', $revision->meta['section_order'][0]);
    }

    public function test_reset_returns_to_the_code_order_for_list_and_regional(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('sortSections', 'rma', 0)
            ->call('resetSectionOrder')
            ->assertDispatched('nexus-toast', message: 'Ordem das secções voltou ao padrão.', tone: 'success')
            ->assertDontSee('Voltar à ordem padrão');

        $report = $report->fresh(['items']);
        $this->assertArrayNotHasKey('section_order', $report->meta ?? []);
        $this->assertNull(BaptismListSections::regionalDefault($regional->id));
        $this->assertSame('batismos', BaptismListSections::blocks($report)[0]);
        $this->assertSame(2, Activity::query()->where('event', 'baptism_list_section_order_updated')->count());

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('sortSections', 'rma', 0)
            ->call('resetPdfAdjustments');
        $this->assertNull(BaptismListSections::regionalDefault($regional->id));
        $this->assertSame('batismos', BaptismListSections::blocks($report->fresh(['items']))[0]);
    }

    public function test_order_is_refused_to_viewer_other_regional_and_forged_keys(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo('visualizar_relatorios');
        Livewire::actingAs($viewer)->test(BaptismListReportPage::class)
            ->assertDontSeeHtml('x-sort:handle')
            ->assertDontSee('Voltar à ordem padrão')
            ->call('sortSections', 'rma', 0)
            ->assertForbidden();
        Livewire::actingAs($viewer)->test(BaptismListReportPage::class)
            ->call('moveSection', 'rma', 'up')
            ->assertForbidden();
        Livewire::actingAs($viewer)->test(BaptismListReportPage::class)
            ->call('resetSectionOrder')
            ->assertForbidden();

        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $outsider = User::factory()->create(['regional_id' => $other->id]);
        $outsider->givePermissionTo(['editar_evento', 'visualizar_relatorios']);
        session(['nexus.active_regional_id' => $other->id]);
        Livewire::actingAs($outsider)->test(BaptismListReportPage::class)
            ->set('reportId', $report->id)
            ->call('sortSections', 'rma', 0)
            ->assertForbidden();

        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('sortSections', 'tipo-inventado', 0)
            ->assertHasErrors('sectionOrder')
            ->call('moveSection', '../batismos', 'up')
            ->assertHasErrors('sectionOrder')
            ->call('moveSection', 'batismos', 'sideways')
            ->assertHasErrors('sectionOrder');

        $this->assertArrayNotHasKey('section_order', $report->fresh()->meta ?? []);
        $this->assertNull(BaptismListSections::regionalDefault($regional->id));
        $this->assertNull(BaptismListSections::regionalDefault($other->id));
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

        foreach ([['batismo', '2026-10-20 18:30:00', 'Batismo A'], ['rma', '2026-10-28 19:30:00', 'RMA'], ['treinamento', '2026-10-24 09:00:00', 'Treinamento de porteiros']] as [$type, $at, $title]) {
            Event::query()->create([
                'regional_id' => $regional->id,
                'title' => $title,
                'event_type_id' => EventType::query()->where('slug', $type)->value('id'),
                'starts_at' => Carbon::parse($at),
                'ends_at' => Carbon::parse($at)->addHours(2),
                'status' => 'published',
                'include_on_baptism_list' => true,
                'created_by' => $user->id,
            ]);
        }

        $report = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user);

        return [$regional, $user, $report->load(['items', 'regional'])];
    }

    private function pdf(BaptismListReport $report): string
    {
        return view('reports.baptism-list.pdf', [
            'report' => $report,
            'sections' => BaptismListDocumentBlocks::orderedSections($report),
        ])->render();
    }

    private function docxXml(BaptismListReport $report): string
    {
        $path = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($path, app(BaptismListDocxExporter::class)->binary($report, BaptismListDocumentBlocks::orderedSections($report)));
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($path);
        $this->assertTrue((new \DOMDocument)->loadXML($xml));

        return $xml;
    }
}
