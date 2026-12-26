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
use App\Services\BaptismListGrouping;
use App\Services\BaptismListReportBuilder;
use App\Services\BaptismListSectionModels;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;
use ZipArchive;

class BaptismListGroupingTest extends TestCase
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

    public function test_defaults_group_recurring_lists_and_rco_but_keep_regional_meetings_per_section(): void
    {
        [, , $report] = $this->bulletin();

        foreach (['batismos', 'mocidade', 'jovens12', 'ensaios', 'santa-ceia', 'rco'] as $key) {
            $this->assertTrue(BaptismListGrouping::grouped($report, $key), $key);
        }
        foreach (['reunioes-regionais', 'rma', 'rla', 'rlm'] as $key) {
            $this->assertFalse(BaptismListGrouping::grouped($report, $key), $key);
        }

        $html = $this->classic($report);

        $this->assertStringContainsString('<td class="date" rowspan="2">20/10</td>', $html);
        $this->assertStringContainsString('<p class="meeting-title">Reunião Quadrimestral DEPAC</p>', $html);
        $this->assertStringNotContainsString('<h2 class="section">Reunião Quadrimestral DEPAC</h2>', $html);
        $this->assertStringContainsString('<p class="meeting-title">RMA</p>', $html);
        $rma = collect(BaptismListDocumentBlocks::build($report, BaptismListDocumentBlocks::orderedSections($report)))->where('section', 'rma')->values();
        $this->assertCount(1, $rma);
        $this->assertSame('intro_list', $rma[0]['type']);
        $this->assertFalse($rma[0]['banner']);
        $this->assertNotEmpty($rma[0]['intro']);
        $this->assertStringNotContainsString('<h2 class="section">', $rma[0]['html']);
    }

    public function test_same_date_merges_date_and_weekday_even_when_the_time_differs(): void
    {
        [$regional, $user] = $this->bulletin();
        Event::query()->create([
            'regional_id' => $regional->id,
            'title' => 'Batismo C',
            'event_type_id' => EventType::query()->where('slug', 'batismo')->value('id'),
            'starts_at' => Carbon::parse('2026-10-20 20:00:00'),
            'ends_at' => Carbon::parse('2026-10-20 22:00:00'),
            'status' => 'published',
            'include_on_baptism_list' => true,
            'created_by' => $user->id,
        ]);
        $report = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user)->load(['items', 'regional']);

        $batismos = collect(BaptismListDocumentBlocks::build($report, BaptismListDocumentBlocks::orderedSections($report)))
            ->firstWhere('section', 'batismos');
        $html = $batismos['html'];
        $this->assertStringContainsString('<td class="date" rowspan="3">20/10</td>', $html);
        $this->assertMatchesRegularExpression('/<td class="day" rowspan="3">[^<]+<\/td><td class="time" rowspan="2">18:30<\/td>/', $html);
        $this->assertSame(1, substr_count($html, '>20/10</td>'));
        $this->assertSame(1, substr_count($html, '>18:30</td>'));
        $this->assertStringContainsString('<tr class="cont"><td class="time">20:00</td>', $html);
        $this->assertSame(2, substr_count($html, '<tr class="cont">'));

        $docx = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($docx, app(BaptismListDocxExporter::class)->binary($report, BaptismListDocumentBlocks::orderedSections($report)));
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($docx) === true);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($docx);
        $this->assertTrue((new \DOMDocument)->loadXML($xml));
        $this->assertSame(1, substr_count($xml, '>20/10<'));
        $this->assertSame(1, substr_count($xml, '>18:30<'));
        $this->assertSame(1, substr_count($xml, '>20:00<'));
    }

    public function test_choices_from_the_first_per_section_version_are_still_read(): void
    {
        [, , $report] = $this->bulletin();
        $report->meta = array_merge($report->meta ?? [], ['grouped_sections' => ['reunioes-regionais']]);

        $this->assertTrue(BaptismListGrouping::grouped($report, 'reunioes-regionais'));
        $this->assertTrue(BaptismListGrouping::grouped($report, 'batismos'));
    }

    public function test_maintainer_switches_sections_and_pdf_word_and_next_revision_follow(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSee('Modelo no PDF e no Word')
            ->call('setLayout', 'batismos', BaptismListGrouping::STANDARD)
            ->assertHasNoErrors();

        $report = $report->fresh(['items', 'regional']);
        $this->assertFalse(BaptismListGrouping::grouped($report, 'batismos'));
        $this->assertTrue(BaptismListGrouping::grouped($report, 'santa-ceia'));
        $this->assertTrue(Activity::query()->where('event', 'layout_updated')->where('subject_id', $report->id)->exists());

        $perSection = $this->classic($report);
        $this->assertStringNotContainsString('rowspan=', $perSection);
        $this->assertSame(2, substr_count($perSection, '<td class="date">20/10</td>'));
        $this->assertStringContainsString('<p class="meeting-title">Batismo A</p>', $perSection);
        $this->assertStringContainsString('<p class="meeting-title">Batismo B</p>', $perSection);
        $batismos = collect(BaptismListDocumentBlocks::build($report, BaptismListDocumentBlocks::orderedSections($report)))
            ->where('section', 'batismos')->values();
        $this->assertSame(['Batismo A', 'Batismo B'], $batismos->pluck('title')->all());
        $this->assertSame([false, false], $batismos->pluck('banner')->all());
        $this->assertStringNotContainsString('<h2 class="section">Batismos</h2>', $perSection);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('setLayout', 'batismos', BaptismListGrouping::GROUPED);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('setLayout', 'reunioes-regionais', BaptismListGrouping::GROUPED);
        $report = $report->fresh(['items', 'regional']);

        $html = $this->classic($report);
        $this->assertStringContainsString('<h2 class="section">Reunião Quadrimestral DEPAC</h2>', $html);
        $this->assertStringNotContainsString('<p class="meeting-title">Reunião Quadrimestral DEPAC</p>', $html);
        $this->assertStringContainsString('<h3 class="group">Reuniões Regionais', $html);
        $this->assertStringContainsString('<td class="date" rowspan="2">20/10</td>', $html);
        $this->assertSame(1, substr_count($html, '>20/10</td>'));
        $this->assertStringContainsString('<tr class="cont">', $html);
        $this->assertStringContainsString('<div class="intro">', $html);

        $docx = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($docx, app(BaptismListDocxExporter::class)->binary($report, BaptismListDocumentBlocks::orderedSections($report)));
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($docx) === true);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($docx);
        $this->assertTrue((new \DOMDocument)->loadXML($xml));
        $this->assertStringContainsString('w:vMerge w:val="restart"', $xml);
        $this->assertStringContainsString('w:vMerge w:val="continue"', $xml);

        $revision = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user, true);
        $this->assertSame(BaptismListGrouping::GROUPED, $revision->meta['section_layouts']['reunioes-regionais']);
        $this->assertTrue(BaptismListGrouping::grouped($revision, 'reunioes-regionais'));

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('setLayout', 'reunioes-regionais', BaptismListGrouping::STANDARD);
        $this->assertFalse(BaptismListGrouping::grouped($revision->fresh(), 'reunioes-regionais'));
    }

    public function test_text_model_without_table_works_grouped_and_ungrouped_in_any_section(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        $page = Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSeeHtml('aria-label="Texto sem tabela"')
            ->call('setSectionModel', 'batismos', BaptismListSectionModels::TEXT)
            ->assertHasNoErrors();

        $blocks = fn () => collect(BaptismListDocumentBlocks::build($report->fresh(['items', 'regional']), BaptismListDocumentBlocks::orderedSections($report->fresh(['items', 'regional']))))
            ->where('section', 'batismos')->values();

        $grouped = $blocks();
        $this->assertCount(1, $grouped);
        $this->assertSame('narrative', $grouped[0]['type']);
        $this->assertStringNotContainsString('<table', $grouped[0]['html']);
        $this->assertCount(2, $grouped[0]['parts'][0]['items']);
        $this->assertStringContainsString('20/10', $grouped[0]['parts'][0]['items'][0]);

        $page->call('setLayout', 'batismos', BaptismListGrouping::STANDARD);
        $single = $blocks();
        $this->assertSame(['Batismo A', 'Batismo B'], $single->pluck('title')->all());
        $this->assertSame(['narrative', 'narrative'], $single->pluck('type')->all());
        $this->assertStringContainsString('<p class="meeting-title">Batismo A</p>', $single[0]['html']);

        $report = $report->fresh(['items', 'regional']);
        $this->assertStringContainsString('Batismo B', $this->classic($report));
        $docx = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($docx, app(BaptismListDocxExporter::class)->binary($report, BaptismListDocumentBlocks::orderedSections($report)));
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($docx) === true);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($docx);
        $this->assertStringContainsString('Batismo B', $xml);
        $destaque = view('reports.baptism-list.pdf-destaque', [
            'report' => $report,
            'sections' => BaptismListDocumentBlocks::orderedSections($report),
        ])->render();
        $this->assertStringContainsString('Batismo B', $destaque);
    }

    public function test_layout_is_refused_to_viewer_other_regional_and_invalid_value(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo('visualizar_relatorios');
        Livewire::actingAs($viewer)->test(BaptismListReportPage::class)
            ->assertDontSee('Modelo no PDF e no Word')
            ->call('setLayout', 'batismos', BaptismListGrouping::STANDARD)
            ->assertForbidden();

        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $outsider = User::factory()->create(['regional_id' => $other->id]);
        $outsider->givePermissionTo(['editar_evento', 'visualizar_relatorios']);
        session(['nexus.active_regional_id' => $other->id]);
        Livewire::actingAs($outsider)->test(BaptismListReportPage::class)
            ->set('reportId', $report->id)
            ->call('setLayout', 'batismos', BaptismListGrouping::STANDARD)
            ->assertForbidden();

        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('setLayout', 'batismos', 'misturado')
            ->assertHasErrors('layout')
            ->call('setLayout', 'avisos', BaptismListGrouping::GROUPED)
            ->assertHasErrors('layout');

        $this->assertSame([], BaptismListGrouping::layouts($report->fresh()));
    }

    public function test_actions_toast_and_adjustments_summary_resets_to_defaults(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertDontSee('Ajustes no PDF e no Word desta lista')
            ->call('setLayout', 'batismos', BaptismListGrouping::STANDARD)
            ->assertDispatched('nexus-toast', message: 'Batismos: desagrupado no PDF e no Word.', tone: 'success')
            ->assertSeeHtml('aria-label="Modelo no PDF e no Word"')
            ->assertSeeHtml('aria-label="Desagrupado"')
            ->assertSee('Desagrupado: sem a faixa da secção')
            ->assertDontSee('Não agrupado')
            ->call('setPageBreak', 'ensaios', 'page')
            ->assertDispatched('nexus-toast', message: 'Ensaios Regionais: começa numa nova página.', tone: 'success')
            ->assertSee('Ajustes no PDF e no Word desta lista')
            ->assertSee('Batismos: desagrupado')
            ->assertSee('Ensaios Regionais: começa numa nova página')
            ->assertSeeHtml('wire:confirm="Voltar tudo ao padrão?')
            ->call('resetPdfAdjustments')
            ->assertDispatched('nexus-toast', message: 'Ajustes do PDF voltaram ao padrão.', tone: 'success')
            ->assertDontSee('Ajustes no PDF e no Word desta lista')
            ->call('setLayout', 'batismos', BaptismListGrouping::GROUPED)
            ->assertDispatched('nexus-toast', message: 'Batismos: agrupado no PDF e no Word.', tone: 'success');

        $report = $report->fresh();
        $this->assertTrue(BaptismListGrouping::grouped($report, 'batismos'));
        $this->assertArrayNotHasKey('page_breaks', $report->meta ?? []);
        $activity = Activity::query()->where('event', 'pdf_adjustments_reset')->where('subject_id', $report->id)->first();
        $this->assertNotNull($activity);
        $this->assertContains('Batismos: desagrupado', $activity->properties['before']);
    }

    public function test_reset_is_refused_to_viewer_and_other_regional(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('setLayout', 'batismos', BaptismListGrouping::STANDARD);

        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo('visualizar_relatorios');
        Livewire::actingAs($viewer)->test(BaptismListReportPage::class)
            ->assertSee('Batismos: desagrupado')
            ->assertDontSee('Voltar tudo ao padrão')
            ->call('resetPdfAdjustments')
            ->assertForbidden();

        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $outsider = User::factory()->create(['regional_id' => $other->id]);
        $outsider->givePermissionTo(['editar_evento', 'visualizar_relatorios']);
        session(['nexus.active_regional_id' => $other->id]);
        Livewire::actingAs($outsider)->test(BaptismListReportPage::class)
            ->set('reportId', $report->id)
            ->call('resetPdfAdjustments')
            ->assertForbidden();

        $this->assertFalse(BaptismListGrouping::grouped($report->fresh(), 'batismos'));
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

        $events = [
            ['batismo', '2026-10-20 18:30:00', 'Batismo A'],
            ['batismo', '2026-10-20 18:30:00', 'Batismo B'],
            ['reuniao', '2026-10-30 19:30:00', 'Reunião Quadrimestral DEPAC'],
            ['rma', '2026-10-28 19:30:00', 'RMA'],
        ];
        foreach ($events as [$type, $at, $title]) {
            $typeId = EventType::query()->where('slug', $type)->value('id');
            if (! $typeId) {
                continue;
            }
            Event::query()->create([
                'regional_id' => $regional->id,
                'title' => $title,
                'event_type_id' => $typeId,
                'starts_at' => Carbon::parse($at),
                'ends_at' => Carbon::parse($at)->addHours(2),
                'status' => 'published',
                'include_on_baptism_list' => true,
                'description' => $type === 'reuniao' ? 'Comparecimento do ministério.' : null,
                'created_by' => $user->id,
            ]);
        }

        $report = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user);

        return [$regional, $user, $report->load(['items', 'regional'])];
    }

    private function classic(BaptismListReport $report): string
    {
        return view('reports.baptism-list.pdf', [
            'report' => $report,
            'sections' => BaptismListDocumentBlocks::orderedSections($report),
        ])->render();
    }
}
