<?php

namespace Tests\Feature;

use App\Livewire\Secretaria\BaptismListReportPage;
use App\Models\BaptismListReport;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\User;
use App\Services\BaptismListDocumentBlocks;
use App\Services\BaptismListReportBuilder;
use App\Services\BaptismListSheetPreview;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BaptismListSheetPreviewTest extends TestCase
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

    public function test_preview_uses_the_pdf_layout_with_section_markers_and_web_fonts(): void
    {
        [, , $report] = $this->bulletin();

        $html = BaptismListSheetPreview::html($report);

        $this->assertStringContainsString('class="sheet-page"', $html);
        $this->assertStringContainsString('data-preview-section="batismos"', $html);
        $this->assertStringContainsString('data-preview-section="rma"', $html);
        $this->assertStringContainsString(route('secretaria.baptism-list.font', 'LiberationSansNarrow-Regular.ttf'), $html);
        $this->assertStringContainsString('Batismo A', $html);
        $this->assertStringNotContainsString('data:image/png;base64', $html);
    }

    public function test_exported_pdf_html_stays_without_preview_markup(): void
    {
        [, , $report] = $this->bulletin();

        $pdf = view('reports.baptism-list.pdf', [
            'report' => $report,
            'sections' => BaptismListDocumentBlocks::orderedSections($report),
        ])->render();

        $this->assertStringNotContainsString('data-preview-section', $pdf);
        $this->assertStringNotContainsString('/fonte/', $pdf);
        $this->assertStringContainsString('resources/fonts/liberation-sans-narrow', str_replace('\\', '/', $pdf));
    }

    public function test_adjusting_a_section_refreshes_the_side_preview_and_focuses_it(): void
    {
        [$regional, $user] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        $page = Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSee('Pré-visualização do PDF / Word')
            ->assertSeeHtml(":class=\"expanded && 'z-[70]'\"")
            ->assertSeeHtml("expanded ? 'fixed inset-3 z-[70] sm:inset-6'")
            ->assertSeeHtml('class="sticky top-20 ')
            ->assertSeeHtml('data-preview-section=&quot;batismos&quot;')
            ->assertSeeHtml('class=&quot;att&quot;');

        $page->call('setSectionMarking', 'batismos', false)
            ->assertSet('previewFocus', 'batismos')
            ->assertSet('previewTick', 1)
            ->assertDontSeeHtml('class=&quot;att&quot;')
            ->call('setPageBreak', 'rma', 'page')
            ->assertSet('previewFocus', 'rma')
            ->assertSet('previewTick', 2);

        $page->call('toggleSheetPreview')
            ->assertSet('sheetPreview', false)
            ->assertDontSee('Pré-visualização do PDF / Word')
            ->assertSee('Mostrar pré-visualização ao lado')
            ->call('setScreen', 'visualizacao')
            ->assertSee('Pré-visualização do PDF / Word');
    }

    public function test_preview_font_route_requires_report_permission_and_known_files(): void
    {
        [$regional] = $this->bulletin();
        $url = route('secretaria.baptism-list.font', 'LiberationSansNarrow-Bold.ttf');

        $this->get($url)->assertRedirect(route('login'));

        $plain = User::factory()->create(['regional_id' => $regional->id]);
        $this->actingAs($plain)->get($url)->assertForbidden();

        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo('visualizar_relatorios');
        $this->actingAs($viewer)->get($url)->assertOk()->assertHeader('Content-Type', 'font/ttf');
        $this->actingAs($viewer)->get('/secretaria/lista-batismos/fonte/COPYING')->assertNotFound();
        $this->actingAs($viewer)->get('/secretaria/lista-batismos/fonte/..%2F..%2F.env')->assertNotFound();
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
