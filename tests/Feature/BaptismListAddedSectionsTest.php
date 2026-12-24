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
use App\Services\BaptismListSections;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class BaptismListAddedSectionsTest extends TestCase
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

    public function test_maintainer_adds_existing_type_as_empty_section_and_events_fill_it_later(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $type = EventType::query()->create(['name' => 'Reunião de Porteiros', 'slug' => 'reuniao-porteiros', 'is_active' => true, 'sort_order' => 999]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSee('Adicionar secção')
            ->assertSee('Reunião de Porteiros')
            ->set('newSectionTypeId', (string) $type->id)
            ->call('addTypeSection')
            ->assertHasNoErrors()
            ->assertDispatched('nexus-toast', tone: 'success')
            ->assertSee('Secção adicionada à mão, ainda sem eventos neste período')
            ->assertSee('Remover secção');

        $report = $report->fresh(['items', 'regional']);
        $this->assertContains('tipo-reuniao-porteiros', BaptismListSections::blocks($report));
        $this->assertSame(['tipo-reuniao-porteiros'], $report->meta['added_sections']);
        $this->assertSame(['tipo-reuniao-porteiros'], BaptismListSections::regionalAdded($regional->id));
        $this->assertSame('Reunião de Porteiros', BaptismListSections::titles($report)['tipo-reuniao-porteiros']);
        $this->assertNull(collect(BaptismListDocumentBlocks::build($report, BaptismListDocumentBlocks::orderedSections($report)))->firstWhere('section', 'tipo-reuniao-porteiros'));
        $this->assertTrue(Activity::query()->where('event', 'baptism_list_section_added')->where('subject_id', $report->id)->exists());

        Event::query()->create([
            'regional_id' => $regional->id,
            'title' => 'Porteiros Central',
            'event_type_id' => $type->id,
            'starts_at' => Carbon::parse('2026-10-22 19:30:00'),
            'ends_at' => Carbon::parse('2026-10-22 21:00:00'),
            'status' => 'published',
            'include_on_baptism_list' => true,
            'created_by' => $user->id,
        ]);
        $report = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user)->load(['items', 'regional']);
        $this->assertSame(1, $report->items->where('section_key', 'tipo-reuniao-porteiros')->where('source_type', 'event')->count());
        $this->assertNotNull(collect(BaptismListDocumentBlocks::build($report, BaptismListDocumentBlocks::orderedSections($report)))->firstWhere('section', 'tipo-reuniao-porteiros'));

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertDontSee('Secção adicionada à mão, ainda sem eventos neste período')
            ->call('removeAddedSection', 'tipo-reuniao-porteiros')
            ->assertHasErrors('sectionOrder');
    }

    public function test_new_category_needs_permission_and_becomes_a_bulletin_type(): void
    {
        [$regional, $user, $report] = $this->bulletin();

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertDontSee('Ou cadastre uma categoria nova')
            ->set('newCategoryName', 'Reunião de Zeladoria')
            ->call('createSectionCategory')
            ->assertHasErrors('newCategoryName');
        $this->assertFalse(EventType::query()->where('name', 'Reunião de Zeladoria')->exists());

        $user->givePermissionTo('gerenciar_avisos');
        Livewire::actingAs($user->fresh())->test(BaptismListReportPage::class)
            ->assertSee('Ou cadastre uma categoria nova')
            ->set('newCategoryName', '  Reunião de   Zeladoria ')
            ->call('createSectionCategory')
            ->assertHasNoErrors()
            ->assertSet('newCategoryName', '')
            ->assertSee('Reunião de Zeladoria')
            ->set('newCategoryName', 'reunião de zeladoria')
            ->call('createSectionCategory')
            ->assertHasErrors('newCategoryName');

        $type = EventType::query()->where('name', 'Reunião de Zeladoria')->firstOrFail();
        $this->assertTrue($type->is_active);
        $this->assertTrue($type->meta['default_include_on_baptism_list']);
        $this->assertSame('tipo-'.$type->slug, BaptismListReportBuilder::sectionForType($type));
        $this->assertContains('tipo-'.$type->slug, BaptismListSections::blocks($report->fresh(['items'])));
        $this->assertSame(1, EventType::query()->where('name', 'Reunião de Zeladoria')->count());
        $this->assertTrue(Activity::query()->where('event', 'baptism_list_category_created')->exists());
    }

    public function test_added_section_follows_next_lists_and_can_be_removed_while_empty(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $type = EventType::query()->create(['name' => 'Culto de Gratidão', 'slug' => 'culto-gratidao', 'is_active' => true, 'sort_order' => 999]);

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->set('newSectionTypeId', (string) $type->id)
            ->call('addTypeSection');

        $next = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-11-15'), $user)->load('items');
        $this->assertContains('tipo-culto-gratidao', BaptismListSections::blocks($next));

        $validated = BaptismListReport::query()->create([
            'regional_id' => $regional->id,
            'issue_date' => Carbon::parse('2026-09-15'),
            'period_start' => Carbon::parse('2026-09-15'),
            'period_end' => Carbon::parse('2026-11-30'),
            'revision' => 0,
            'status' => BaptismListReport::STATUS_READY,
            'meta' => [],
        ]);
        $this->assertNotContains('tipo-culto-gratidao', BaptismListSections::blocks($validated->load('items')));

        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSet('reportId', $next->id)
            ->call('removeAddedSection', 'tipo-culto-gratidao')
            ->assertHasNoErrors()
            ->assertDispatched('nexus-toast', message: 'Secção Culto de Gratidão removida da lista.', tone: 'success');

        $this->assertNotContains('tipo-culto-gratidao', BaptismListSections::blocks($next->fresh(['items'])));
        $this->assertSame([], BaptismListSections::regionalAdded($regional->id));
        $this->assertTrue(EventType::query()->whereKey($type->id)->exists());
    }

    public function test_adding_sections_is_refused_to_viewer_other_regional_and_fixed_or_repeated_types(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $type = EventType::query()->create(['name' => 'Culto de Gratidão', 'slug' => 'culto-gratidao', 'is_active' => true, 'sort_order' => 999]);

        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo('visualizar_relatorios');
        Livewire::actingAs($viewer)->test(BaptismListReportPage::class)
            ->assertDontSee('Adicionar secção')
            ->set('newSectionTypeId', (string) $type->id)
            ->call('addTypeSection')
            ->assertForbidden();

        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $outsider = User::factory()->create(['regional_id' => $other->id]);
        $outsider->givePermissionTo(['editar_evento', 'visualizar_relatorios', 'gerenciar_avisos']);
        session(['nexus.active_regional_id' => $other->id]);
        Livewire::actingAs($outsider)->test(BaptismListReportPage::class)
            ->set('reportId', $report->id)
            ->set('newSectionTypeId', (string) $type->id)
            ->call('addTypeSection')
            ->assertForbidden();

        session(['nexus.active_regional_id' => $regional->id]);
        $batismo = EventType::query()->where('slug', 'batismo')->value('id');
        $treinamento = EventType::query()->where('slug', 'treinamento')->value('id');
        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->set('newSectionTypeId', (string) $batismo)
            ->call('addTypeSection')
            ->assertHasErrors('newSectionTypeId')
            ->set('newSectionTypeId', (string) $treinamento)
            ->call('addTypeSection')
            ->assertHasErrors('newSectionTypeId')
            ->call('removeAddedSection', 'tipo-treinamento')
            ->assertHasErrors('sectionOrder');

        $this->assertArrayNotHasKey('added_sections', $report->fresh()->meta ?? []);
        $this->assertSame([], BaptismListSections::regionalAdded($regional->id));
        $this->assertSame([], BaptismListSections::regionalAdded($other->id));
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

        foreach ([['batismo', '2026-10-20 18:30:00', 'Batismo A'], ['treinamento', '2026-10-24 09:00:00', 'Treinamento de porteiros']] as [$type, $at, $title]) {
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
        session(['nexus.active_regional_id' => $regional->id]);

        return [$regional, $user, $report->load(['items', 'regional'])];
    }
}
