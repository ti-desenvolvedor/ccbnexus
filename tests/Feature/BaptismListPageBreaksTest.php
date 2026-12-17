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
use App\Services\BaptismListReportBuilder;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BaptismListPageBreaksTest extends TestCase
{
    use RefreshDatabase;

    public function test_section_break_moves_section_to_new_column_or_page_and_survives_revision(): void
    {
        [$regional, $user] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSee('Quebra no PDF antes desta secção')
            ->call('setPageBreak', 'ensaios', 'page');

        $pages = $this->pages($this->latest($regional));
        $this->assertCount(2, $pages);
        $this->assertStringNotContainsString('Ensaios Regionais', $pages[0]['left'].$pages[0]['right']);
        $this->assertStringContainsString('Ensaios Regionais', $pages[1]['left']);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('setPageBreak', 'ensaios', 'column')
            ->assertSee('No Word a nova coluna não se aplica');

        $pages = $this->pages($this->latest($regional));
        $this->assertCount(1, $pages);
        $this->assertStringContainsString('Batismos', $pages[0]['left']);
        $this->assertStringNotContainsString('Ensaios Regionais', $pages[0]['left']);
        $this->assertStringContainsString('Ensaios Regionais', $pages[0]['right']);

        $builder = app(BaptismListReportBuilder::class);
        $builder->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user);
        $revision = $builder->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user, true);
        $this->assertSame(['ensaios' => 'column'], $revision->meta['page_breaks']);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('setPageBreak', 'ensaios', 'auto');
        $this->assertSame([], $revision->fresh()->meta['page_breaks']);
    }

    public function test_page_break_is_refused_to_viewer_other_regional_and_invalid_values(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        session(['nexus.active_regional_id' => $regional->id]);

        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo('visualizar_relatorios');
        Livewire::actingAs($viewer)->test(BaptismListReportPage::class)
            ->assertDontSee('Quebra no PDF antes desta secção')
            ->call('setPageBreak', 'ensaios', 'page')
            ->assertForbidden();

        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $outsider = User::factory()->create(['regional_id' => $other->id]);
        $outsider->givePermissionTo(['editar_evento', 'visualizar_relatorios']);
        session(['nexus.active_regional_id' => $other->id]);
        Livewire::actingAs($outsider)->test(BaptismListReportPage::class)
            ->set('reportId', $report->id)
            ->call('setPageBreak', 'ensaios', 'page')
            ->assertForbidden();

        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->call('setPageBreak', 'ensaios', 'meio')
            ->assertHasErrors('page_break');

        $this->assertArrayNotHasKey('page_breaks', $report->fresh()->meta ?? []);
    }

    public function test_notice_never_splits_between_columns(): void
    {
        [$regional, , $report] = $this->bulletin();

        for ($i = 1; $i <= 14; $i++) {
            BaptismListReportItem::query()->create([
                'baptism_list_report_id' => $report->id,
                'section_key' => 'avisos',
                'sort_order' => 500 + $i,
                'is_visible' => true,
                'source_type' => 'notice',
                'payload' => [
                    'title' => 'Aviso número '.$i,
                    'body' => str_repeat('Texto do aviso para a irmandade da regional. ', 14).'FIM-'.$i.'.',
                ],
            ]);
        }

        $columns = collect($this->pages($report->fresh(['items', 'regional'])))
            ->flatMap(fn ($page) => [$page['left'], $page['right']]);

        $this->assertGreaterThanOrEqual(2, $columns->filter(fn ($html) => str_contains($html, 'Aviso número'))->count());
        for ($i = 1; $i <= 14; $i++) {
            $column = $columns->first(fn ($html) => str_contains($html, 'Aviso número '.$i.'<'));
            $this->assertNotNull($column, 'Aviso '.$i);
            $this->assertStringContainsString('FIM-'.$i.'.', $column, 'Aviso '.$i.' partido entre colunas');
        }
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
                'created_by' => $user->id,
            ]);
        }

        $report = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user);

        return [$regional, $user, $report];
    }

    private function latest(Regional $regional): BaptismListReport
    {
        return BaptismListReport::query()
            ->where('regional_id', $regional->id)
            ->orderByDesc('revision')
            ->firstOrFail()
            ->load(['items', 'regional']);
    }

    /**
     * @return list<array{left: string, right: string}>
     */
    private function pages(BaptismListReport $report): array
    {
        $html = view('reports.baptism-list.pdf', [
            'report' => $report,
            'sections' => BaptismListDocumentBlocks::orderedSections($report),
        ])->render();

        $pages = [];
        foreach (array_slice(explode('<div class="sheet-page"', $html), 1) as $chunk) {
            [, $afterLeft] = explode('<td class="col col-left">', $chunk, 2);
            [$left, $right] = explode('<td class="col col-right">', $afterLeft, 2);
            $pages[] = ['left' => $left, 'right' => $right];
        }

        return $pages;
    }
}
