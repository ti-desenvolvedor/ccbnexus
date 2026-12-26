<?php

namespace Tests\Feature;

use App\Livewire\Agenda\EventForm;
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
use App\Services\EventService;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class BaptismListAudienceGroupsTest extends TestCase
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

    private const RESTRICTED = 'Para os irmãos Anciães e Diáconos.';

    private const WIDER = 'Para os irmãos Anciães, Diáconos, Cooperadores do Ofício Ministerial, Cooperadores de Jovens e Menores e Encarregados Regionais de Orquestra.';

    public function test_same_day_rlm_with_different_audiences_comes_out_in_groups_under_one_title(): void
    {
        [$regional, $user] = $this->scenario();
        $report = $this->grouped($regional, $user);

        $blocks = collect(BaptismListDocumentBlocks::build($report, BaptismListDocumentBlocks::orderedSections($report)))
            ->where('section', 'rlm')->values();

        $this->assertCount(2, $blocks);
        $this->assertSame('intro_list', $blocks[0]['type']);
        $this->assertSame(self::RESTRICTED, $blocks[0]['intro']);
        $this->assertTrue($blocks[0]['banner']);
        $this->assertSame(2, $blocks[0]['count']);
        $this->assertSame(['08:00'], array_column($blocks[0]['rows'], 'time'));
        $this->assertSame(self::WIDER, $blocks[1]['intro']);
        $this->assertSame('', $blocks[1]['title']);
        $this->assertFalse($blocks[1]['banner']);
        $this->assertTrue($blocks[1]['continued']);
        $this->assertSame(['10:00'], array_column($blocks[1]['rows'], 'time'));
        $this->assertStringNotContainsString('<h2', $blocks[1]['html']);

        $classic = view('reports.baptism-list.pdf', ['report' => $report, 'sections' => BaptismListDocumentBlocks::orderedSections($report)])->render();
        $this->assertStringContainsString(e(self::RESTRICTED), $classic);
        $this->assertStringContainsString(e(self::WIDER), $classic);
        $this->assertSame(1, substr_count($classic, '>RLM - Reunião Local Ministerial</h2>'));

        $destaque = view('reports.baptism-list.pdf-destaque', ['report' => $report, 'sections' => BaptismListDocumentBlocks::orderedSections($report)])->render();
        $this->assertStringContainsString(e(self::WIDER), $destaque);
        $this->assertSame(1, substr_count($destaque, '<h2>RLM - Reunião Local Ministerial</h2>'));
        $this->assertStringContainsString('2 datas', $destaque);

        $xml = $this->docxXml($report);
        $this->assertStringContainsString(e(self::RESTRICTED), $xml);
        $this->assertStringContainsString(e(self::WIDER), $xml);
    }

    public function test_one_text_edited_in_the_list_or_equal_audiences_keep_a_single_table(): void
    {
        [$regional, $user] = $this->scenario();
        $report = $this->grouped($regional, $user);
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSee(self::RESTRICTED)
            ->assertSee(self::WIDER)
            ->assertSee('Usar um texto só')
            ->call('editSectionDescription', 'rlm')
            ->call('saveSectionDescription')
            ->assertHasNoErrors();

        $report = $report->fresh(['items', 'regional']);
        $rlm = collect(BaptismListDocumentBlocks::build($report, BaptismListDocumentBlocks::orderedSections($report)))
            ->where('section', 'rlm')->values();
        $this->assertCount(1, $rlm);
        $this->assertSame(self::RESTRICTED, $rlm[0]['intro']);
        $this->assertCount(2, $rlm[0]['rows']);
    }

    public function test_meetings_without_their_own_audience_keep_the_default_text_in_one_table(): void
    {
        [$regional, $user] = $this->scenario(withAudience: false);
        $report = $this->grouped($regional, $user);

        $rlm = collect(BaptismListDocumentBlocks::build($report, BaptismListDocumentBlocks::orderedSections($report)))
            ->where('section', 'rlm')->values();

        $this->assertCount(1, $rlm);
        $this->assertSame(BaptismListReportBuilder::DEFAULT_AUDIENCE_INTROS['rlm'], $rlm[0]['intro']);
        $this->assertCount(2, $rlm[0]['rows']);
    }

    public function test_ungrouped_rlm_shows_each_meeting_with_its_own_audience(): void
    {
        [$regional, $user] = $this->scenario();
        $report = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user)->load(['items', 'regional']);
        $this->assertFalse(BaptismListGrouping::grouped($report, 'rlm'));

        $rlm = collect(BaptismListDocumentBlocks::build($report, BaptismListDocumentBlocks::orderedSections($report)))
            ->where('section', 'rlm')->values();

        $this->assertSame([self::RESTRICTED, self::WIDER], $rlm->pluck('intro')->all());
    }

    public function test_event_form_saves_the_audience_keeps_other_meta_and_clears_it(): void
    {
        [$regional, $user, $restricted] = $this->scenario();
        $restricted->update(['meta' => array_merge($restricted->meta ?? [], ['excel_key' => 'rlm-1'])]);

        Livewire::actingAs($user)
            ->test(EventForm::class, ['event' => $restricted->fresh()])
            ->assertSet('bulletin_audience', self::RESTRICTED)
            ->set('tab', 'people')
            ->assertDontSee('Público na lista de batismos')
            ->set('tab', 'main')
            ->assertSee('Público na lista de batismos')
            ->set('bulletin_audience', str_repeat('a', EventService::BULLETIN_AUDIENCE_MAX + 1))
            ->set('tab', 'people')
            ->call('saveDraft')
            ->assertHasErrors(['bulletin_audience'])
            ->assertSet('tab', 'main');
        $this->assertSame(self::RESTRICTED, EventService::bulletinAudience($restricted->fresh()));

        Livewire::actingAs($user)
            ->test(EventForm::class, ['event' => $restricted->fresh()])
            ->set('bulletin_audience', "  Para os   irmãos Anciães.\n ")
            ->call('saveDraft')
            ->assertHasNoErrors();
        $meta = $restricted->fresh()->meta;
        $this->assertSame('Para os irmãos Anciães.', $meta[EventService::BULLETIN_AUDIENCE_KEY]);
        $this->assertSame('rlm-1', $meta['excel_key']);

        Livewire::actingAs($user)
            ->test(EventForm::class, ['event' => $restricted->fresh()])
            ->set('bulletin_audience', '')
            ->call('saveDraft')
            ->assertHasNoErrors();
        $this->assertSame(['excel_key' => 'rlm-1'], $restricted->fresh()->meta);
    }

    public function test_types_without_audience_text_hide_the_field_and_drop_the_value(): void
    {
        [$regional, $user, $restricted] = $this->scenario();

        Livewire::actingAs($user)
            ->test(EventForm::class, ['event' => $restricted->fresh()])
            ->set('event_type_id', EventType::query()->where('slug', 'batismo')->value('id'))
            ->set('whatsapp_enabled', false)
            ->set('tab', 'main')
            ->assertDontSee('Público na lista de batismos')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $this->assertNull(EventService::bulletinAudience($restricted->fresh()));
    }

    public function test_viewer_and_other_regional_cannot_force_a_single_text(): void
    {
        [$regional, $user] = $this->scenario();
        $report = $this->grouped($regional, $user);

        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo('visualizar_relatorios');
        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::actingAs($viewer)->test(BaptismListReportPage::class)
            ->assertSee(self::WIDER)
            ->assertDontSee('Usar um texto só')
            ->set('editingDescriptionKey', 'rlm')
            ->set('sectionDescription', 'Texto indevido')
            ->call('saveSectionDescription')
            ->assertForbidden();

        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $outsider = User::factory()->create(['regional_id' => $other->id]);
        $outsider->givePermissionTo(['editar_evento', 'visualizar_relatorios']);
        session(['nexus.active_regional_id' => $other->id]);
        Livewire::actingAs($outsider)->test(BaptismListReportPage::class)
            ->set('reportId', $report->id)
            ->set('editingDescriptionKey', 'rlm')
            ->set('sectionDescription', 'Texto indevido')
            ->call('saveSectionDescription')
            ->assertForbidden();

        $this->assertArrayNotHasKey('section_models', $report->fresh()->meta ?? []);
    }

    /**
     * @return array{0: Regional, 1: User, 2: Event}
     */
    private function scenario(bool $withAudience = true): array
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CcbReferenceDataSeeder::class);

        $regional = Regional::query()->create(['name' => 'Regional Teste', 'slug' => 'regional-teste-'.uniqid(), 'is_active' => true]);
        $user = User::factory()->create(['regional_id' => $regional->id, 'is_super_admin' => true]);
        $user->givePermissionTo(['editar_evento', 'visualizar_relatorios']);
        $rlm = EventType::query()->where('slug', 'rlm')->value('id');

        $events = app(EventService::class);
        $restricted = $events->store([
            'regional_id' => $regional->id,
            'title' => 'RLM restrita',
            'event_type_id' => $rlm,
            'starts_at' => Carbon::parse('2026-10-24 08:00:00'),
            'ends_at' => Carbon::parse('2026-10-24 09:30:00'),
            'status' => 'published',
            'include_on_baptism_list' => true,
            'bulletin_audience' => $withAudience ? self::RESTRICTED : '',
        ], $user);
        $events->store([
            'regional_id' => $regional->id,
            'title' => 'RLM ampliada',
            'event_type_id' => $rlm,
            'starts_at' => Carbon::parse('2026-10-24 10:00:00'),
            'ends_at' => Carbon::parse('2026-10-24 12:00:00'),
            'status' => 'published',
            'include_on_baptism_list' => true,
            'bulletin_audience' => $withAudience ? self::WIDER : '',
        ], $user);

        return [$regional, $user, $restricted];
    }

    private function grouped(Regional $regional, User $user): BaptismListReport
    {
        app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user);
        $this->setLayout($regional, $user);

        return BaptismListReport::query()->where('regional_id', $regional->id)->latest('id')->firstOrFail()->load(['items', 'regional']);
    }

    private function setLayout(Regional $regional, User $user): void
    {
        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('setLayout', 'rlm', BaptismListGrouping::GROUPED)
            ->assertHasNoErrors();
    }

    private function docxXml(BaptismListReport $report): string
    {
        $docx = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($docx, app(BaptismListDocxExporter::class)->binary($report, BaptismListDocumentBlocks::orderedSections($report)));
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($docx) === true);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($docx);

        return $xml;
    }
}
