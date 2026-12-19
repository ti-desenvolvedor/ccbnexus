<?php

namespace Tests\Feature;

use App\Livewire\Secretaria\BaptismListReportPage;
use App\Models\BaptismListReport;
use App\Models\BaptismListReportItem;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\User;
use App\Services\BaptismListDocumentBlocks;
use App\Services\BaptismListDocxExporter;
use App\Services\BaptismListReportBuilder;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;
use ZipArchive;

class BaptismListClosingNoteTest extends TestCase
{
    use RefreshDatabase;

    private const CUSTOM = 'Em 25/12 a coleta será para Construções & Reformas.';

    public function test_maintainer_edits_closing_note_and_it_reaches_preview_pdfs_word_and_next_revision(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->set('screen', 'visualizacao')
            ->assertSee(BaptismListDocumentBlocks::CLOSING_NOTE_SINGLE_COLLECTION)
            ->call('editClosingNote')
            ->assertSet('closingNote', BaptismListDocumentBlocks::CLOSING_NOTE_SINGLE_COLLECTION)
            ->set('closingNote', self::CUSTOM)
            ->call('saveClosingNote')
            ->assertHasNoErrors()
            ->assertSet('editingClosingNote', false)
            ->assertSee(self::CUSTOM);

        $report = $report->fresh(['items', 'regional']);
        $sections = BaptismListDocumentBlocks::orderedSections($report);
        $classic = view('reports.baptism-list.pdf', ['report' => $report, 'sections' => $sections])->render();
        $highlight = view('reports.baptism-list.pdf-destaque', ['report' => $report, 'sections' => $sections])->render();
        $escaped = e(self::CUSTOM);
        $this->assertStringContainsString($escaped, $classic);
        $this->assertStringNotContainsString(BaptismListDocumentBlocks::CLOSING_NOTE_SINGLE_COLLECTION, $classic);
        $this->assertStringContainsString($escaped, $highlight);

        $docx = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($docx, app(BaptismListDocxExporter::class)->binary($report, $sections));
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($docx) === true);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($docx);
        $this->assertStringContainsString('Construções &amp; Reformas', $xml);

        $this->assertTrue(Activity::query()
            ->where('event', 'closing_note_updated')
            ->where('subject_id', $report->id)
            ->where('causer_id', $user->id)
            ->exists());

        $revision = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user, true);
        $this->assertGreaterThan($report->revision, $revision->revision);
        $this->assertSame(self::CUSTOM, $revision->meta['closing_note']);
    }

    public function test_closing_note_is_edited_from_the_special_collections_card_on_listagem(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSet('screen', 'listagem')
            ->assertSeeInOrder(['Coletas especiais', 'Texto da coleta única (fim do boletim)', BaptismListDocumentBlocks::CLOSING_NOTE_SINGLE_COLLECTION, 'Editar texto'])
            ->call('editClosingNote')
            ->assertSee('Salvar texto')
            ->set('closingNote', self::CUSTOM)
            ->call('saveClosingNote')
            ->assertHasNoErrors()
            ->assertSet('screen', 'listagem')
            ->assertSee(self::CUSTOM)
            ->assertDontSee('Salvar texto');

        $this->assertSame(self::CUSTOM, $report->fresh()->meta['closing_note'] ?? null);

        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo('visualizar_relatorios');
        Livewire::actingAs($viewer)->test(BaptismListReportPage::class)
            ->assertSee(self::CUSTOM)
            ->assertDontSee('Editar texto');
    }

    public function test_default_text_depends_on_visible_special_collection_and_custom_text_wins(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        $render = fn () => view('reports.baptism-list.pdf', [
            'report' => $report->fresh(['items', 'regional']),
            'sections' => BaptismListDocumentBlocks::orderedSections($report->fresh(['items', 'regional'])),
        ])->render();

        $this->assertStringContainsString(BaptismListDocumentBlocks::CLOSING_NOTE_SINGLE_COLLECTION, $render());
        $this->assertStringNotContainsString('Nas demais datas', $render());

        $collection = BaptismListReportItem::query()->create([
            'baptism_list_report_id' => $report->id,
            'section_key' => 'coletas-especiais',
            'sort_order' => 600,
            'is_visible' => true,
            'source_type' => 'manual',
            'payload' => ['title' => 'Coleta especial', 'body' => 'Dia 25/12 coleta para Construções.'],
        ]);
        $this->assertStringContainsString(BaptismListDocumentBlocks::CLOSING_NOTE, $render());

        $collection->update(['is_visible' => false]);
        $this->assertStringNotContainsString('Nas demais datas', $render());

        $collection->update(['is_visible' => true]);
        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('editClosingNote')
            ->assertSet('closingNote', BaptismListDocumentBlocks::CLOSING_NOTE)
            ->set('closingNote', self::CUSTOM)
            ->call('saveClosingNote')
            ->assertHasNoErrors();
        $this->assertStringContainsString(e(self::CUSTOM), $render());
        $this->assertStringNotContainsString('Nas demais datas', $render());
    }

    public function test_empty_text_restores_default_and_long_text_is_refused(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('editClosingNote')
            ->set('closingNote', str_repeat('a', 501))
            ->call('saveClosingNote')
            ->assertHasErrors('closingNote')
            ->set('closingNote', self::CUSTOM)
            ->call('saveClosingNote')
            ->call('editClosingNote')
            ->call('restoreClosingNote');

        $this->assertArrayNotHasKey('closing_note', $report->fresh()->meta ?? []);
    }

    public function test_viewer_and_other_regional_cannot_edit_closing_note(): void
    {
        [$regional, , $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo('visualizar_relatorios');
        Livewire::actingAs($viewer)->test(BaptismListReportPage::class)
            ->set('screen', 'visualizacao')
            ->assertSee(BaptismListDocumentBlocks::CLOSING_NOTE_SINGLE_COLLECTION)
            ->assertDontSee('Editar texto')
            ->set('closingNote', self::CUSTOM)
            ->call('saveClosingNote')
            ->assertForbidden();

        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $outsider = User::factory()->create(['regional_id' => $other->id]);
        $outsider->givePermissionTo(['editar_evento', 'visualizar_relatorios']);
        session(['nexus.active_regional_id' => $other->id]);
        Livewire::actingAs($outsider)->test(BaptismListReportPage::class)
            ->set('reportId', $report->id)
            ->set('closingNote', self::CUSTOM)
            ->call('saveClosingNote')
            ->assertForbidden();

        $this->assertArrayNotHasKey('closing_note', $report->fresh()->meta ?? []);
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
            'title' => 'Batismo',
            'event_type_id' => EventType::query()->where('slug', 'batismo')->value('id'),
            'starts_at' => Carbon::parse('2026-10-20 18:30:00'),
            'ends_at' => Carbon::parse('2026-10-20 20:30:00'),
            'status' => 'published',
            'include_on_baptism_list' => true,
            'created_by' => $user->id,
        ]);

        $report = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user);

        return [$regional, $user, $report];
    }
}
