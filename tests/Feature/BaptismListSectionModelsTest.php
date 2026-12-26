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

class BaptismListSectionModelsTest extends TestCase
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

    private const DESCRIPTION = 'Para os candidatos e seus familiares, com chegada 30 minutos antes.';

    public function test_defaults_keep_baptism_as_table_with_marking_and_rma_with_description_without_marking(): void
    {
        [, , $report] = $this->bulletin();

        $batismos = $this->block($report, 'batismos');
        $this->assertSame('list', $batismos['type']);
        $this->assertTrue($batismos['marking']);
        $this->assertNull($batismos['intro']);
        $this->assertStringContainsString('<td class="att">', $batismos['html']);

        $rma = $this->block($report, 'rma');
        $this->assertSame('intro_list', $rma['type']);
        $this->assertFalse($rma['marking']);
        $this->assertSame(BaptismListReportBuilder::DEFAULT_AUDIENCE_INTROS['rma'], $rma['intro']);
        $this->assertStringContainsString('<td class="loc-wide">', $rma['html']);
        $this->assertStringNotContainsString('<td class="att">', $rma['html']);
    }

    public function test_long_location_breaks_line_only_when_the_marking_column_is_shown(): void
    {
        [, , $report] = $this->bulletin();
        foreach ($report->items as $item) {
            $item->update(['payload' => array_merge($item->payload ?? [], ['location_label' => 'Embu-Guaçu – Central'])]);
        }
        $report = $report->fresh(['items', 'regional']);

        $this->assertStringContainsString('<td class="loc">Embu&#8209;Guaçu<br>Central</td>', $this->block($report, 'batismos')['html']);

        $wide = $this->block($report, 'rma')['html'];
        $this->assertStringContainsString('<td class="loc-wide">Embu&#8209;Guaçu – Central</td>', $wide);
        $this->assertStringNotContainsString('Guaçu<br>', $wide);
        $this->assertStringContainsString("Embu\u{2011}Guaçu – Central", $this->docxXml($report));
    }

    public function test_maintainer_configures_model_description_and_marking_per_section(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSee('Modelo da secção')
            ->assertSee('Coluna de marcação (quem atende)')
            ->call('setSectionModel', 'batismos', BaptismListSectionModels::TABLE_DESCRIPTION)
            ->assertDispatched('nexus-toast', message: 'Batismos: tabela com descrição.', tone: 'success')
            ->call('editSectionDescription', 'batismos')
            ->set('sectionDescription', self::DESCRIPTION)
            ->call('saveSectionDescription')
            ->assertHasNoErrors()
            ->call('setSectionMarking', 'batismos', false)
            ->assertDispatched('nexus-toast', message: 'Batismos: coluna de marcação oculta.', tone: 'success')
            ->call('setSectionMarking', 'rma', true)
            ->assertSee('Batismos: tabela com descrição')
            ->assertSee('Batismos: sem marcação')
            ->assertSee('Batismos: descrição editada')
            ->assertSee('Reunião do Ministério e Administração - RMA: com marcação');

        $report = $report->fresh(['items', 'regional']);
        $batismos = $this->block($report, 'batismos');
        $this->assertSame('intro_list', $batismos['type']);
        $this->assertSame(self::DESCRIPTION, $batismos['intro']);
        $this->assertStringContainsString('<div class="intro">'.e(self::DESCRIPTION).'</div>', $batismos['html']);
        $this->assertStringNotContainsString('<td class="att">', $batismos['html']);
        $this->assertStringContainsString('<td class="att">', $this->block($report, 'rma')['html']);

        $sections = BaptismListDocumentBlocks::orderedSections($report);
        $this->assertStringContainsString(e(self::DESCRIPTION), view('reports.baptism-list.pdf', ['report' => $report, 'sections' => $sections])->render());
        $this->assertStringContainsString(e(self::DESCRIPTION), view('reports.baptism-list.pdf-destaque', ['report' => $report, 'sections' => $sections])->render());
        $this->assertStringContainsString(e(self::DESCRIPTION), $this->docxXml($report));

        $this->assertSame(4, Activity::query()->where('event', 'section_model_updated')->where('subject_id', $report->id)->count());

        $revision = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user, true);
        $this->assertSame(self::DESCRIPTION, BaptismListSectionModels::config($revision, 'batismos')['description']);
        $this->assertFalse(BaptismListSectionModels::config($revision, 'batismos')['marking']);
        $this->assertTrue(BaptismListSectionModels::config($revision, 'rma')['marking']);
    }

    public function test_section_model_saved_as_regional_default_seeds_only_new_lists_of_that_regional(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSee('Modelo e marcação são o padrão da regional.')
            ->call('setSectionModel', 'batismos', BaptismListSectionModels::TABLE_DESCRIPTION)
            ->call('setSectionMarking', 'batismos', false)
            ->assertSee('Definir como padrão')
            ->call('saveSectionModelDefault', 'batismos')
            ->assertDispatched('nexus-toast', message: 'Batismos: modelo e marcação definidos como padrão. As próximas listas da regional começam assim.', tone: 'success');

        $this->assertSame(
            ['batismos' => ['model' => BaptismListSectionModels::TABLE_DESCRIPTION, 'marking' => false]],
            BaptismListSectionModels::regionalDefaults($regional->id),
        );
        $this->assertSame(1, Activity::query()->where('event', 'section_model_default_updated')->where('subject_id', $report->id)->count());

        $builder = app(BaptismListReportBuilder::class);
        $next = $builder->generateOrSync($regional->id, Carbon::parse('2026-11-15'), $user);
        $this->assertSame(BaptismListSectionModels::TABLE_DESCRIPTION, BaptismListSectionModels::config($next, 'batismos')['model']);
        $this->assertFalse(BaptismListSectionModels::config($next, 'batismos')['marking']);
        $this->assertSame(BaptismListSectionModels::defaultMarking('rma'), BaptismListSectionModels::config($next, 'rma')['marking']);

        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $foreign = $builder->generateOrSync($other->id, Carbon::parse('2026-11-15'), $user);
        $this->assertSame(BaptismListSectionModels::TABLE, BaptismListSectionModels::config($foreign, 'batismos')['model']);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->set('reportId', $report->id)
            ->call('setSectionModel', 'batismos', BaptismListSectionModels::TABLE)
            ->call('setSectionMarking', 'batismos', true)
            ->call('saveSectionModelDefault', 'batismos');

        $this->assertSame([], BaptismListSectionModels::regionalDefaults($regional->id));
        $this->assertSame(BaptismListSectionModels::TABLE_DESCRIPTION, BaptismListSectionModels::config($next->fresh(), 'batismos')['model']);
    }

    public function test_regional_default_is_refused_to_viewer_and_other_regional(): void
    {
        [$regional, , $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo('visualizar_relatorios');
        Livewire::actingAs($viewer)->test(BaptismListReportPage::class)
            ->assertDontSee('Definir como padrão')
            ->call('saveSectionModelDefault', 'batismos')
            ->assertForbidden();

        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $outsider = User::factory()->create(['regional_id' => $other->id]);
        $outsider->givePermissionTo(['editar_evento', 'visualizar_relatorios']);
        session(['nexus.active_regional_id' => $other->id]);
        Livewire::actingAs($outsider)->test(BaptismListReportPage::class)
            ->set('reportId', $report->id)
            ->call('saveSectionModelDefault', 'batismos')
            ->assertForbidden();

        $this->assertSame([], BaptismListSectionModels::regionalDefaults($regional->id));
        $this->assertSame(0, Activity::query()->where('event', 'section_model_default_updated')->count());
    }

    public function test_back_to_default_values_clears_the_override(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('setSectionModel', 'rma', BaptismListSectionModels::TABLE)
            ->call('setSectionModel', 'rma', BaptismListSectionModels::TABLE_DESCRIPTION)
            ->call('editSectionDescription', 'rma')
            ->assertSet('sectionDescription', BaptismListReportBuilder::DEFAULT_AUDIENCE_INTROS['rma'])
            ->call('saveSectionDescription');

        $this->assertSame([], BaptismListSectionModels::overrides($report->fresh()));
    }

    public function test_section_models_are_refused_to_viewer_other_regional_and_invalid_values(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo('visualizar_relatorios');
        Livewire::actingAs($viewer)->test(BaptismListReportPage::class)
            ->assertDontSee('Modelo da secção')
            ->call('setSectionModel', 'batismos', BaptismListSectionModels::TABLE_DESCRIPTION)
            ->assertForbidden();
        Livewire::actingAs($viewer)->test(BaptismListReportPage::class)
            ->call('setSectionMarking', 'batismos', false)
            ->assertForbidden();
        Livewire::actingAs($viewer)->test(BaptismListReportPage::class)
            ->set('editingDescriptionKey', 'batismos')
            ->set('sectionDescription', 'x')
            ->call('saveSectionDescription')
            ->assertForbidden();

        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $outsider = User::factory()->create(['regional_id' => $other->id]);
        $outsider->givePermissionTo(['editar_evento', 'visualizar_relatorios']);
        session(['nexus.active_regional_id' => $other->id]);
        Livewire::actingAs($outsider)->test(BaptismListReportPage::class)
            ->set('reportId', $report->id)
            ->call('setSectionMarking', 'batismos', false)
            ->assertForbidden();

        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('setSectionModel', 'batismos', 'cartaz')
            ->assertHasErrors('sectionModel')
            ->call('setSectionModel', 'avisos', BaptismListSectionModels::TABLE)
            ->assertHasErrors('sectionModel')
            ->call('editSectionDescription', 'batismos')
            ->set('sectionDescription', str_repeat('a', BaptismListSectionModels::DESCRIPTION_MAX + 1))
            ->call('saveSectionDescription')
            ->assertHasErrors('sectionDescription');

        $this->assertSame([], BaptismListSectionModels::overrides($report->fresh()));
    }

    public function test_regional_meetings_switch_between_text_table_and_table_with_description(): void
    {
        [$regional, $user] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);
        Event::query()->create([
            'regional_id' => $regional->id,
            'title' => 'RRM EA',
            'description' => 'Convocação ministerial da regional.',
            'event_type_id' => EventType::query()->where('slug', 'rrm')->value('id'),
            'starts_at' => Carbon::parse('2026-11-08 09:00:00'),
            'ends_at' => Carbon::parse('2026-11-08 12:00:00'),
            'status' => 'published',
            'include_on_baptism_list' => true,
            'created_by' => $user->id,
        ]);
        $report = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user)->load(['items', 'regional']);
        $key = BaptismListReportBuilder::REGIONAL_MEETINGS_PERIOD_KEY;

        $this->assertSame(BaptismListSectionModels::TEXT, BaptismListSectionModels::config($report, $key)['model']);
        $this->assertSame('narrative', $this->block($report, 'rrm', 'title', 'Reunião Regional Ministerial (RRM)')['type']);

        $page = Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSee('Texto sem tabela')
            ->call('setSectionModel', $key, BaptismListSectionModels::TABLE)
            ->assertDispatched('nexus-toast', message: 'Reuniões Regionais: tabela sem descrição.', tone: 'success');

        $report = $report->fresh(['items', 'regional']);
        $table = $this->block($report, 'rrm');
        $this->assertSame('list', $table['type']);
        $this->assertSame('08/11', $table['rows'][0]['date']);
        $this->assertFalse($table['marking']);
        $this->assertStringNotContainsString('<td class="att">', $table['html']);
        $this->assertStringContainsString('08/11', $this->docxXml($report));

        $page->call('setSectionModel', $key, BaptismListSectionModels::TABLE_DESCRIPTION)
            ->call('setSectionMarking', $key, true);
        $described = $this->block($report->fresh(['items', 'regional']), 'rrm');
        $this->assertSame('intro_list', $described['type']);
        $this->assertNotEmpty($described['intro']);
        $this->assertStringContainsString('<td class="att">', $described['html']);

        $page->call('setSectionModel', $key, BaptismListSectionModels::TEXT)
            ->call('setSectionMarking', $key, false);
        $this->assertSame([], BaptismListSectionModels::overrides($report->fresh()));
        $this->assertSame('narrative', $this->block($report->fresh(['items', 'regional']), 'rrm', 'title', 'Reunião Regional Ministerial (RRM)')['type']);
    }

    /**
     * @return array<string, mixed>
     */
    private function block(BaptismListReport $report, string $section, string $field = 'section', ?string $value = null): array
    {
        $blocks = BaptismListDocumentBlocks::build($report, BaptismListDocumentBlocks::orderedSections($report));
        foreach ($blocks as $block) {
            if (($block['type'] ?? null) !== 'group' && ($block[$field] ?? null) === ($value ?? $section)) {
                return $block;
            }
        }
        $this->fail("Secção {$section} não encontrada.");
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

        foreach ([['batismo', '2026-10-20 18:30:00', 'Batismo A'], ['rma', '2026-10-28 19:30:00', 'RMA']] as [$type, $at, $title]) {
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
}
