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

class BaptismListRichAudienceTest extends TestCase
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

    public function test_event_form_keeps_bold_and_lines_and_drops_unsafe_markup(): void
    {
        [, $user, $event] = $this->scenario('Texto simples');

        Livewire::actingAs($user)
            ->test(EventForm::class, ['event' => $event->fresh()])
            ->set('bulletin_audience', '<b>Para os irmãos</b> Anciães<div>e Diáconos</div><script>alert(1)</script><a href="x" onclick="y">link</a>')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $this->assertSame(
            '<b>Para os irmãos</b> Anciães<div>e Diáconos</div>alert(1)link',
            EventService::bulletinAudience($event->fresh())
        );
    }

    public function test_list_renders_the_audience_html_in_pdf_destaque_word_and_secretaria(): void
    {
        $html = '<b>Para os irmãos Anciães</b><div>e Diáconos &amp; Cooperadores</div>';
        [$regional, $user] = $this->scenario($html);
        $report = $this->grouped($regional, $user);

        $block = collect(BaptismListDocumentBlocks::build($report, BaptismListDocumentBlocks::orderedSections($report)))
            ->firstWhere('section', 'rlm');
        $this->assertSame($html, $block['intro']);
        $this->assertStringContainsString('<div class="intro"><b>Para os irmãos Anciães</b><div>e Diáconos &amp; Cooperadores</div></div>', $block['html']);

        $sections = BaptismListDocumentBlocks::orderedSections($report);
        $classic = view('reports.baptism-list.pdf', ['report' => $report, 'sections' => $sections])->render();
        $this->assertStringContainsString('<b>Para os irmãos Anciães</b>', $classic);
        $this->assertStringNotContainsString('&lt;b&gt;', $classic);

        $destaque = view('reports.baptism-list.pdf-destaque', ['report' => $report, 'sections' => $sections])->render();
        $this->assertStringContainsString('<b>Para os irmãos Anciães</b>', $destaque);
        $this->assertStringNotContainsString('&lt;b&gt;', $destaque);

        $xml = $this->docxXml($report);
        $this->assertStringContainsString('Para os irmãos Anciães', $xml);
        $this->assertStringContainsString('e Diáconos &amp; Cooperadores', $xml);
        $this->assertStringNotContainsString('&lt;b&gt;', $xml);
        $this->assertMatchesRegularExpression('/<w:b\b[^>]*\/>.*?Para os irmãos Anciães/s', $xml);

        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSeeHtml('<b>Para os irmãos Anciães</b>');
    }

    public function test_section_description_from_the_editor_is_sanitized_and_printed_with_html(): void
    {
        [$regional, $user] = $this->scenario('Texto do evento');
        $report = $this->grouped($regional, $user);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('editSectionDescription', 'rlm')
            ->set('sectionDescription', '<u>Para todos</u><div>os irmãos</div><iframe src="x"></iframe>')
            ->call('saveSectionDescription')
            ->assertHasNoErrors();

        $report = $report->fresh(['items', 'regional']);
        $block = collect(BaptismListDocumentBlocks::build($report, BaptismListDocumentBlocks::orderedSections($report)))
            ->firstWhere('section', 'rlm');
        $this->assertSame('<u>Para todos</u><div>os irmãos</div>', $block['intro']);
        $this->assertStringContainsString('<div class="intro"><u>Para todos</u><div>os irmãos</div></div>', $block['html']);
    }

    public function test_plain_audience_keeps_its_line_breaks_as_html(): void
    {
        [$regional, $user] = $this->scenario('Para os irmãos <i>Anciães</i>');
        $report = $this->grouped($regional, $user);

        $block = collect(BaptismListDocumentBlocks::build($report, BaptismListDocumentBlocks::orderedSections($report)))
            ->firstWhere('section', 'rlm');
        $this->assertStringContainsString('<i>Anciães</i>', $block['html']);
    }

    public function test_draft_list_prints_today_when_its_date_already_passed(): void
    {
        $report = new BaptismListReport(['issue_date' => '2026-12-20', 'status' => BaptismListReport::STATUS_DRAFT]);

        Carbon::setTestNow('2026-12-24 11:00:00');
        $this->assertSame('2026-12-24', BaptismListDocumentBlocks::displayDate($report)->toDateString());
        $this->assertSame('24 de dezembro de 2026', BaptismListDocumentBlocks::issueDateLabel($report));

        Carbon::setTestNow('2026-12-18 11:00:00');
        $this->assertSame('2026-12-20', BaptismListDocumentBlocks::displayDate($report)->toDateString());
    }

    public function test_approved_list_keeps_the_later_of_list_date_and_approval_date(): void
    {
        Carbon::setTestNow('2027-01-10 11:00:00');

        $approvedBefore = new BaptismListReport([
            'issue_date' => '2026-12-20',
            'status' => BaptismListReport::STATUS_READY,
            'meta' => ['publication' => ['approved_at' => '2026-12-18T15:00:00-03:00']],
        ]);
        $this->assertSame('2026-12-20', BaptismListDocumentBlocks::displayDate($approvedBefore)->toDateString());

        $approvedAfter = new BaptismListReport([
            'issue_date' => '2026-12-20',
            'status' => BaptismListReport::STATUS_READY,
            'meta' => ['publication' => ['approved_at' => '2026-12-24T23:30:00-03:00']],
        ]);
        $this->assertSame('2026-12-24', BaptismListDocumentBlocks::displayDate($approvedAfter)->toDateString());

        $archived = new BaptismListReport([
            'issue_date' => '2026-12-20',
            'status' => BaptismListReport::STATUS_ARCHIVED,
            'meta' => ['publication' => ['approved_at' => '2026-12-22T10:00:00-03:00']],
        ]);
        $this->assertSame('2026-12-22', BaptismListDocumentBlocks::displayDate($archived)->toDateString());
    }

    /**
     * @return array{0: Regional, 1: User, 2: Event}
     */
    private function scenario(string $audience): array
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CcbReferenceDataSeeder::class);

        $regional = Regional::query()->create(['name' => 'Regional Rich', 'slug' => 'regional-rich-'.uniqid(), 'is_active' => true]);
        $user = User::factory()->create(['regional_id' => $regional->id, 'is_super_admin' => true]);
        $user->givePermissionTo(['editar_evento', 'visualizar_relatorios']);

        $event = app(EventService::class)->store([
            'regional_id' => $regional->id,
            'title' => 'RLM',
            'event_type_id' => EventType::query()->where('slug', 'rlm')->value('id'),
            'starts_at' => Carbon::parse('2026-10-24 08:00:00'),
            'ends_at' => Carbon::parse('2026-10-24 09:30:00'),
            'status' => 'published',
            'include_on_baptism_list' => true,
            'bulletin_audience' => $audience,
        ], $user);

        return [$regional, $user, $event];
    }

    private function grouped(Regional $regional, User $user): BaptismListReport
    {
        app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user);
        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('setLayout', 'rlm', BaptismListGrouping::GROUPED)
            ->assertHasNoErrors();

        return BaptismListReport::query()->where('regional_id', $regional->id)->latest('id')->firstOrFail()->load(['items', 'regional']);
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
