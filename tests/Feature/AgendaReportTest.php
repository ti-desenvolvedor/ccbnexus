<?php

namespace Tests\Feature;

use App\Livewire\Secretaria\AgendaReportPage;
use App\Models\Administration;
use App\Models\AgendaReport;
use App\Models\AgendaReportShareLink;
use App\Models\Event;
use App\Models\Regional;
use App\Models\User;
use App\Services\Agenda\AgendaReportBuilder;
use App\Services\Agenda\AgendaReportRemoval;
use App\Services\Agenda\AgendaReportReview;
use App\Services\Agenda\AgendaReportSettings;
use App\Services\Agenda\AgendaReportShareLinks;
use App\Services\Agenda\AgendaYearBook;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AgendaReportTest extends TestCase
{
    use RefreshDatabase;

    private Regional $regional;

    private Regional $other;

    private User $secretary;

    private int $year;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->year = (int) now()->year;
        $this->regional = Regional::query()->create(['name' => 'Regional Itapecerica', 'slug' => 'itapecerica', 'is_active' => true]);
        $this->other = Regional::query()->create(['name' => 'Regional Embu', 'slug' => 'embu', 'is_active' => true]);
        $this->secretary = $this->user($this->regional, ['visualizar_evento', 'editar_evento', 'visualizar_relatorios']);
        $this->event($this->regional, 'Culto de março', '03-04 19:30');
        $this->event($this->other, 'Evento de Embu', '03-05 19:30');
        session(['nexus.active_regional_id' => $this->regional->id]);
    }

    public function test_generating_freezes_the_document_and_numbers_revisions(): void
    {
        $first = $this->generate();

        $this->assertSame(1, $first->revision);
        $this->assertSame(AgendaReport::STATUS_DRAFT, $first->status);
        $this->assertSame(1, $first->event_count);
        $this->assertSame('Regional Itapecerica', $first->document['regionalName']);
        $this->assertDatabaseHas('activity_log', ['event' => 'agenda_report_generated', 'subject_id' => $first->id]);

        $this->event($this->regional, 'Ensaio de abril', '04-10 15:00');
        $second = $this->generate();

        $this->assertSame(2, $second->revision);
        $this->assertSame(2, $second->event_count);
        $this->assertSame(1, $first->fresh()->event_count);
        $this->assertStringNotContainsString('Ensaio de abril', json_encode($first->fresh()->document));
        $this->assertStringNotContainsString('Evento de Embu', json_encode($second->document));
    }

    public function test_settings_drop_pages_renumber_the_index_and_hide_holidays(): void
    {
        $report = $this->generate([
            'title' => 'Calendário',
            'pages' => ['cover' => false, 'listing' => false, 'notes' => false, 'end_cover' => false],
            'holidays' => false,
            'legend' => false,
        ]);

        $pages = collect($report->document['pages']);
        $this->assertSame('index', $pages->first()['kind']);
        $this->assertSame(range(1, $pages->count()), $pages->pluck('number')->all());
        $this->assertSame([], $pages->whereIn('kind', ['cover', 'listing', 'notes', 'end-cover'])->all());

        $index = $pages->first()['entries'];
        $this->assertSame('Janeiro', $index[0]['label']);
        $this->assertSame(2, $index[0]['page']);
        $this->assertCount(12, $index);

        $month = $pages->firstWhere('kind', 'month');
        $this->assertFalse($month['showLegend']);
        $this->assertFalse($month['hasHoliday']);
        $this->assertSame('Calendário', $report->document['title']);

        $html = view('reports.agenda.year-book', $report->document)->render();
        $this->assertStringNotContainsString('Dia com compromisso', $html);
    }

    public function test_default_settings_are_saved_per_regional(): void
    {
        $settings = app(AgendaReportSettings::class);
        $settings->saveDefault($this->regional->id, ['title' => 'Caderno', 'channel' => 'whatsapp', 'status' => 'xpto'], $this->secretary);

        $mine = $settings->forRegional($this->regional->id);
        $this->assertSame('Caderno', $mine['title']);
        $this->assertSame('whatsapp', $mine['channel']);
        $this->assertSame('', $mine['status']);
        $this->assertSame('Agenda', $settings->forRegional($this->other->id)['title']);
        $this->assertDatabaseHas('activity_log', ['event' => 'agenda_report_default_saved']);
    }

    public function test_only_secretaria_of_the_active_regional_generates(): void
    {
        $reader = $this->user($this->regional, ['visualizar_evento', 'visualizar_relatorios']);
        $this->assertThrows(fn () => $this->generate([], $reader), AuthorizationException::class);

        $outsider = $this->user($this->other, ['visualizar_evento', 'editar_evento', 'visualizar_relatorios']);
        $this->assertThrows(fn () => $this->generate([], $outsider), AuthorizationException::class);

        $this->assertThrows(
            fn () => app(AgendaReportBuilder::class)->generate($this->secretary, $this->regional->id, $this->year + 10, []),
            ValidationException::class,
        );
        $this->assertDatabaseCount('agenda_reports', 0);
    }

    public function test_other_regional_cannot_open_pdf_or_preview(): void
    {
        $report = $this->generate();
        $outsider = $this->user($this->other, ['visualizar_evento', 'editar_evento', 'visualizar_relatorios']);

        $this->actingAs($outsider)->get(route('secretaria.agenda-report.pdf', $report))->assertForbidden();
        $this->actingAs($outsider)->get(route('secretaria.agenda-report.preview', $report))->assertForbidden();

        $this->actingAs($this->user($this->regional, ['visualizar_evento']))
            ->get(route('secretaria.agenda-report.preview', $report))
            ->assertForbidden();
    }

    public function test_pdf_and_preview_render_the_frozen_document(): void
    {
        $report = $this->generate();

        $pdf = $this->actingAs($this->secretary)->get(route('secretaria.agenda-report.pdf', $report));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
        $this->assertStringContainsString('agenda-itapecerica-'.$this->year.'-r01.pdf', (string) $pdf->headers->get('content-disposition'));

        $this->actingAs($this->secretary)->get(route('secretaria.agenda-report.preview', $report))
            ->assertOk()
            ->assertSee('Culto de março')
            ->assertSee(route('secretaria.agenda-report.font', 'DejaVuSans.ttf'), false)
            ->assertSee('logo-ccb-on-dark.png', false)
            ->assertSee('sheet--cover', false)
            ->assertSee('Janeiro a dezembro')
            ->assertDontSee('PRÉVIA — NÃO OFICIAL', false);

        $html = view('reports.agenda.year-book', $report->document)->render();
        $this->assertStringContainsString('logo-ccb-on-dark.png', $html);
        $this->assertStringContainsString('cover-rule.png', $html);
        $this->assertStringContainsString('sheet--inner', $html);
        $this->assertStringContainsString('page-foot', $html);
        $this->assertStringContainsString('@page { size: A4 portrait; margin: 0; }', $html);
        $this->assertFileExists(public_path('images/logo-ccb-on-dark.png'));
        $this->assertFileExists(public_path('images/logo-ccb-light.png'));

        $pdfFull = Pdf::loadView('reports.agenda.year-book', $report->document)
            ->setPaper('a4', 'portrait')
            ->setOption('font_height_ratio', AgendaYearBook::PDF_FONT_HEIGHT_RATIO);
        $pdfFull->render();
        $this->assertSame(count($report->document['pages']), $pdfFull->getDomPDF()->getCanvas()->get_page_count());

        $this->actingAs($this->secretary)->get(route('secretaria.agenda-report.font', 'DejaVuSans.ttf'))->assertOk();
        $this->actingAs($this->secretary)->get('/secretaria/relatorio-agenda/fonte/..%2F..%2F.env')->assertNotFound();
    }

    public function test_approval_needs_a_check_and_locks_the_revision(): void
    {
        $report = $this->generate();
        $review = app(AgendaReportReview::class);
        $reader = $this->user($this->regional, ['visualizar_evento', 'visualizar_relatorios']);

        $this->assertThrows(fn () => $review->approve($report, $this->secretary, $this->regional->id), ValidationException::class);
        $this->assertThrows(fn () => $review->approve($report, $reader, $this->regional->id), AuthorizationException::class);

        $review->toggleCheck($report, $reader, $this->regional->id);
        $this->assertSame(1, $report->checks()->count());
        $this->assertThrows(fn () => $review->toggleCheck($report, $this->secretary, $this->other->id), AuthorizationException::class);

        $approved = $review->approve($report, $this->secretary, $this->regional->id);
        $this->assertTrue($approved->isApproved());
        $this->assertSame($this->secretary->id, $approved->approved_by);
        $this->assertDatabaseHas('activity_log', ['event' => 'agenda_report_approved', 'subject_id' => $report->id]);

        $this->assertThrows(fn () => $review->toggleCheck($approved, $reader, $this->regional->id), ValidationException::class);
        $this->assertThrows(fn () => $review->reject($approved, $this->secretary, 'Corrigir o mês de março', $this->regional->id), ValidationException::class);
    }

    public function test_reject_requires_a_reason_and_is_logged(): void
    {
        $report = $this->generate();
        $review = app(AgendaReportReview::class);

        $this->assertThrows(fn () => $review->reject($report, $this->secretary, 'curto', $this->regional->id), ValidationException::class);

        $rejected = $review->reject($report, $this->secretary, 'Falta o ensaio regional de abril', $this->regional->id);
        $this->assertSame('Falta o ensaio regional de abril', $rejected->rejection_reason);
        $this->assertTrue($rejected->isDraft());
        $this->assertDatabaseHas('activity_log', ['event' => 'agenda_report_rejected', 'subject_id' => $report->id]);
    }

    public function test_share_links_follow_the_newest_and_the_approved_revision(): void
    {
        $first = $this->generate();
        $links = app(AgendaReportShareLinks::class);

        $this->assertThrows(
            fn () => $links->create($first, $this->secretary, AgendaReportShareLink::KIND_APPROVED, $this->regional->id),
            ValidationException::class,
        );

        $preview = $links->create($first, $this->secretary, AgendaReportShareLink::KIND_PREVIEW, $this->regional->id);
        $this->assertSame($preview->id, $links->create($first, $this->secretary, AgendaReportShareLink::KIND_PREVIEW, $this->regional->id)->id);
        $this->assertSame(64, strlen($preview->getRawOriginal('token_hash')));
        $this->assertNotSame($preview->token, $preview->getRawOriginal('token'));

        $review = app(AgendaReportReview::class);
        $review->toggleCheck($first, $this->secretary, $this->regional->id);
        $review->approve($first, $this->secretary, $this->regional->id);
        $approvedLink = $links->create($first->fresh(), $this->secretary, AgendaReportShareLink::KIND_APPROVED, $this->regional->id);

        $this->event($this->regional, 'Ensaio de abril', '04-10 15:00');
        $this->generate();
        auth()->logout();

        $response = $this->get($preview->url());
        $response->assertOk()
            ->assertSee('Prévia para revisão')
            ->assertSee('R02')
            ->assertSee('Ensaio de abril')
            ->assertSee('PRÉVIA — NÃO OFICIAL', false)
            ->assertSee('id="shared-print"', false)
            ->assertDontSee(route('secretaria.agenda-report.pdf', $first), false)
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertHeaderMissing('Content-Disposition');
        $this->assertStringContainsString("default-src 'none'", (string) $response->headers->get('Content-Security-Policy'));

        $this->get($approvedLink->url())
            ->assertOk()
            ->assertSee('Versão aprovada')
            ->assertSee('R01')
            ->assertDontSee('Ensaio de abril')
            ->assertSee('APROVADA EM', false);

        $this->get(route('agenda-report.shared.font', [$preview->token, 'DejaVuSerif.ttf']))->assertOk();
        $this->assertSame(1, $preview->fresh()->views_count);
        $this->assertDatabaseHas('activity_log', ['event' => 'agenda_share_link_created']);
        $this->assertDatabaseHas('activity_log', ['event' => 'agenda_share_link_viewed']);
    }

    public function test_revoked_expired_unknown_and_foreign_links_fail(): void
    {
        $report = $this->generate();
        $links = app(AgendaReportShareLinks::class);
        $link = $links->create($report, $this->secretary, AgendaReportShareLink::KIND_PREVIEW, $this->regional->id);

        $outsider = $this->user($this->other, ['visualizar_evento', 'editar_evento', 'visualizar_relatorios']);
        $this->assertThrows(fn () => $links->revoke($report, $link->id, $outsider, $this->other->id), AuthorizationException::class);
        $this->assertThrows(fn () => $links->create($report, $outsider, AgendaReportShareLink::KIND_PREVIEW, $this->regional->id), AuthorizationException::class);

        $links->revoke($report, $link->id, $this->secretary, $this->regional->id);
        $this->get($link->url())->assertNotFound()->assertSee('Link indisponível');
        $this->get(route('agenda-report.shared.font', [$link->token, 'DejaVuSans.ttf']))->assertNotFound();

        $fresh = $links->create($report, $this->secretary, AgendaReportShareLink::KIND_PREVIEW, $this->regional->id);
        $this->assertNotSame($link->id, $fresh->id);
        $this->travel(AgendaReportShareLinks::VALID_DAYS + 1)->days();
        $this->get($fresh->url())->assertNotFound();
        $this->get(route('agenda-report.shared', str_repeat('a', AgendaReportShareLinks::TOKEN_LENGTH)))->assertNotFound();
    }

    public function test_page_generates_approves_and_shares(): void
    {
        $reader = $this->user($this->regional, ['visualizar_evento', 'visualizar_relatorios']);

        Livewire::actingAs($this->secretary)
            ->test(AgendaReportPage::class)
            ->set('year', $this->year)
            ->assertSee('Relatório da agenda')
            ->assertSee('Nenhuma revisão de '.$this->year)
            ->set('settings.title', 'Caderno')
            ->call('generate')
            ->assertHasNoErrors()
            ->assertSee('Atualizar R01')
            ->assertSee('R01')
            ->assertSee('Baixar PDF')
            ->assertSeeHtml('title="Baixar PDF"')
            ->assertSeeHtml('title="Abrir em tela cheia"')
            ->assertSee(route('secretaria.agenda-report.preview', AgendaReport::query()->sole()), false)
            ->call('approve')
            ->assertHasErrors('review')
            ->call('toggleCheck')
            ->call('approve')
            ->assertHasNoErrors()
            ->assertSee('Aprovada')
            ->assertDontSee('Atualizar R01')
            ->call('createShareLink', AgendaReportShareLink::KIND_APPROVED)
            ->assertHasNoErrors()
            ->call('saveDefault');

        $this->assertSame('Caderno', AgendaReport::query()->sole()->settings['title']);
        $this->assertSame(1, AgendaReportShareLink::query()->where('kind', 'approved')->count());
        $this->assertSame('Caderno', app(AgendaReportSettings::class)->forRegional($this->regional->id)['title']);

        Livewire::actingAs($reader)
            ->test(AgendaReportPage::class)
            ->set('year', $this->year)
            ->assertSee('Você pode ver e conferir')
            ->assertDontSee('Compartilhar para revisão')
            ->call('generate')
            ->assertForbidden();

        Livewire::actingAs($reader)
            ->test(AgendaReportPage::class)
            ->set('year', $this->year)
            ->call('refreshDraft')
            ->assertForbidden();
    }

    public function test_page_hides_other_regionals_and_requires_report_permission(): void
    {
        $this->generate();
        $outsider = $this->user($this->other, ['visualizar_evento', 'editar_evento', 'visualizar_relatorios']);
        session(['nexus.active_regional_id' => $this->other->id]);

        Livewire::actingAs($outsider)
            ->test(AgendaReportPage::class)
            ->set('year', $this->year)
            ->assertSee('Nenhuma revisão de '.$this->year)
            ->assertSet('reportId', null)
            ->call('selectRevision', AgendaReport::query()->sole()->id)
            ->assertSet('reportId', null);

        $this->actingAs($this->user($this->regional, ['visualizar_evento']))
            ->get(route('secretaria.agenda-report'))
            ->assertForbidden();
    }

    public function test_page_survives_odd_years_in_the_url(): void
    {
        foreach (['abc', '1900', (string) ($this->year + 1)] as $year) {
            $this->actingAs($this->secretary)
                ->get(route('secretaria.agenda-report', ['ano' => $year]))
                ->assertOk()
                ->assertSee('Relatório da agenda');
        }

        Livewire::actingAs($this->secretary)
            ->test(AgendaReportPage::class)
            ->set('year', 'abc')
            ->assertSet('year', fn ($year) => in_array($year, AgendaReportBuilder::allowedYears(), true))
            ->call('generate')
            ->assertHasNoErrors();
    }

    public function test_event_color_marks_the_day_the_row_and_the_legend(): void
    {
        $bras = $this->event($this->regional, 'Batismo Brás', '03-06 18:30');
        $bras->update(['report_color' => 'blue']);
        $this->event($this->regional, 'Reunião sem cor', '03-07 18:30')->update(['report_color' => 'red']);

        $report = $this->generate(['color_labels' => ['blue' => '  Eventos   do Brás ', 'red' => 'Inválida']]);

        $this->assertSame('Eventos do Brás', $report->settings['color_labels']['blue']);
        $this->assertArrayNotHasKey('red', $report->settings['color_labels']);
        $this->assertSame('Evento em destaque (vinho)', $report->document['colorLegends']['wine']);

        $march = collect($report->document['pages'])->first(fn (array $page) => $page['kind'] === 'month' && $page['name'] === 'Março' && ! $page['continued']);
        $days = collect($march['calendar'])->flatten(1)->where('inMonth', true)->keyBy('day');
        $this->assertSame('blue', $days[6]['color']);
        $this->assertNull($days[7]['color']);
        $this->assertNull($days[4]['color']);

        $html = view('reports.agenda.year-book', $report->document)->render();
        $this->assertStringContainsString('<span class="mark busy c-blue">6</span>', $html);
        $this->assertStringContainsString('<span class="mark busy">7</span>', $html);
        $this->assertStringContainsString('Eventos do Brás', $html);
        $this->assertStringContainsString('<table class="entry c-blue">', $html);
        $this->assertStringNotContainsString('c-red', $html);
    }

    public function test_draft_revision_can_be_updated_in_place(): void
    {
        $report = $this->generate();
        app(AgendaReportReview::class)->toggleCheck($report, $this->secretary, $this->regional->id);
        $this->event($this->regional, 'Ensaio novo', '04-10 15:00');

        $updated = app(AgendaReportBuilder::class)->refresh($report, $this->secretary, $this->regional->id, []);

        $this->assertSame($report->id, $updated->id);
        $this->assertSame(1, $updated->revision);
        $this->assertSame(AgendaReport::STATUS_DRAFT, $updated->status);
        $this->assertSame(2, $updated->event_count);
        $this->assertSame(0, $updated->checks()->count());
        $this->assertStringContainsString('Ensaio novo', json_encode($updated->document));
        $this->assertStringNotContainsString('22:00', json_encode($updated->document));
        $this->assertDatabaseHas('activity_log', ['event' => 'agenda_report_updated', 'subject_id' => $report->id]);
    }

    public function test_approved_revision_cannot_be_updated(): void
    {
        $report = $this->generate();
        $review = app(AgendaReportReview::class);
        $review->toggleCheck($report, $this->secretary, $this->regional->id);
        $review->approve($report->fresh(), $this->secretary, $this->regional->id);
        $before = $report->fresh()->document;

        try {
            app(AgendaReportBuilder::class)->refresh($report->fresh(), $this->secretary, $this->regional->id, []);
            $this->fail('Revisão aprovada não pode ser atualizada.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('review', $e->errors());
        }

        $this->assertSame($before, $report->fresh()->document);
        $this->assertSame(AgendaReport::STATUS_APPROVED, $report->fresh()->status);
    }

    public function test_other_regional_cannot_update_the_draft(): void
    {
        $report = $this->generate();
        $outsider = $this->user($this->other, ['visualizar_evento', 'editar_evento', 'visualizar_relatorios']);

        $this->expectException(AuthorizationException::class);
        app(AgendaReportBuilder::class)->refresh($report, $outsider, $this->other->id, []);
    }

    public function test_book_shows_only_the_start_time(): void
    {
        $json = json_encode($this->generate()->document, JSON_UNESCAPED_UNICODE);

        $this->assertStringContainsString('19:30', $json);
        $this->assertStringNotContainsString('22:00', $json, 'O término do evento não sai no relatório.');
    }

    public function test_month_pages_fill_the_sheet_without_overflowing_the_pdf(): void
    {
        for ($day = 1; $day <= 22; $day++) {
            $date = sprintf('05-%02d', $day);
            $this->event($this->regional, 'Reunião da manhã '.$day, $date.' 09:00');
            $this->event($this->regional, 'Reunião da tarde '.$day, $date.' 15:00');
        }

        $report = $this->generate(['pages' => ['cover' => false, 'index' => false, 'listing' => false, 'notes' => false, 'end_cover' => false]]);
        $may = collect($report->document['pages'])->filter(fn (array $page) => $page['kind'] === 'month' && $page['name'] === 'Maio')->values();

        $this->assertGreaterThanOrEqual(15, count($may[0]['rows']));
        $this->assertGreaterThanOrEqual(21, count($may[1]['rows']));

        $pdf = Pdf::loadView('reports.agenda.year-book', $report->document)
            ->setPaper('a4')
            ->setOption('font_height_ratio', AgendaYearBook::PDF_FONT_HEIGHT_RATIO);
        $pdf->render();
        $this->assertSame(count($report->document['pages']), $pdf->getDomPDF()->getCanvas()->get_page_count());
    }

    public function test_administration_book_lists_its_events_and_optionally_the_regional_ones(): void
    {
        [$itapecerica, $cotia, $clerk] = $this->administrations();
        $builder = app(AgendaReportBuilder::class);

        $own = $builder->generate($clerk, $this->regional->id, $this->year, [], $itapecerica->id);
        $this->assertSame($itapecerica->id, $own->administration_id);
        $this->assertSame('administration', $own->settings['scope']);
        $this->assertSame(1, $own->event_count);
        $this->assertSame('Itapecerica · Regional Itapecerica', $own->document['regionalName']);
        $this->assertStringNotContainsString('Ensaio Cotia', view('reports.agenda.year-book', $own->document)->render());

        $withRegional = $builder->generate($clerk, $this->regional->id, $this->year, ['scope' => 'administration_regional'], $itapecerica->id);
        $this->assertSame(2, $withRegional->revision);
        $this->assertSame(2, $withRegional->event_count);
        $this->assertTrue($withRegional->document['markRegional']);
        $this->assertStringContainsString('com os eventos regionais', $withRegional->document['filterNote']);
        $html = view('reports.agenda.year-book', $withRegional->document)->render();
        $this->assertStringContainsString('Culto de março <span class="tag">Regional</span>', $html);
        $this->assertStringNotContainsString('Ensaio Itapecerica <span class="tag">', $html);

        $unmarked = $builder->generate($clerk, $this->regional->id, $this->year, ['scope' => 'administration_regional', 'mark_regional' => false], $itapecerica->id);
        $this->assertStringNotContainsString('class="tag"', view('reports.agenda.year-book', $unmarked->document)->render());

        // Abrangência de caderno da regional não vale no caderno da administração.
        $invalid = $builder->generate($clerk, $this->regional->id, $this->year, ['scope' => 'all'], $itapecerica->id);
        $this->assertSame('administration', $invalid->settings['scope']);

        $regionalBook = $this->generate();
        $this->assertNull($regionalBook->administration_id);
        $this->assertSame(1, $regionalBook->revision);
        $this->assertSame(3, $regionalBook->event_count);
        $this->assertSame(1, $this->generate(['scope' => 'regional'])->event_count);

        $this->assertThrows(
            fn () => $builder->generate($clerk, $this->regional->id, $this->year, [], $cotia->id),
            AuthorizationException::class,
        );
        $foreign = Administration::query()->create(['regional_id' => $this->other->id, 'name' => 'Embu', 'slug' => 'embu', 'is_active' => true]);
        $this->assertThrows(
            fn () => $builder->generate(User::factory()->create(['is_super_admin' => true]), $this->regional->id, $this->year, [], $foreign->id),
            AuthorizationException::class,
        );
    }

    public function test_excluded_events_leave_the_book_with_their_whole_series(): void
    {
        $series = $this->event($this->regional, 'Ensaio mensal', '05-02 15:00');
        Event::query()->create([
            'regional_id' => $this->regional->id,
            'parent_event_id' => $series->id,
            'title' => 'Ensaio mensal',
            'starts_at' => $this->year.'-06-06 15:00:00',
            'ends_at' => $this->year.'-06-06 17:00:00',
            'status' => 'published',
            'is_occurrence' => true,
        ]);

        $candidates = collect(app(AgendaYearBook::class)->candidates($this->secretary, $this->year));
        $this->assertSame(['Culto de março', 'Ensaio mensal'], $candidates->pluck('title')->all());
        $this->assertSame(2, $candidates->firstWhere('id', $series->id)['count']);
        $this->assertTrue($candidates->firstWhere('id', $series->id)['regional']);

        $report = $this->generate(['excluded_events' => [$series->id, 'x', -3]]);
        $this->assertSame([$series->id], $report->settings['excluded_events']);
        $this->assertSame(1, $report->event_count);
        $this->assertStringNotContainsString('Ensaio mensal', view('reports.agenda.year-book', $report->document)->render());

        $saved = app(AgendaReportSettings::class)->saveDefault($this->regional->id, ['excluded_events' => [$series->id]], $this->secretary);
        $this->assertSame([$series->id], $saved['excluded_events']);
        $this->assertSame([], app(AgendaReportSettings::class)->forRegional($this->regional->id)['excluded_events']);
    }

    public function test_page_follows_the_administration_context_and_keeps_links_apart(): void
    {
        [$itapecerica, , $clerk] = $this->administrations();
        $regionalBook = $this->generate();
        $links = app(AgendaReportShareLinks::class);
        $regionalLink = $links->create($regionalBook, $this->secretary, AgendaReportShareLink::KIND_PREVIEW, $this->regional->id);

        session(['nexus.active_administration_id' => $itapecerica->id]);
        $this->actingAs($clerk);
        $page = Livewire::test(AgendaReportPage::class)
            ->call('setYear', $this->year)
            ->assertSet('reportId', null)
            ->assertSee('Itapecerica · Regional Itapecerica')
            ->assertSee('Desta administração e os eventos regionais')
            ->call('selectRevision', $regionalBook->id)
            ->assertSet('reportId', null)
            ->set('settings.scope', 'administration_regional')
            ->call('openEventPicker')
            ->assertSee('Ensaio Itapecerica')
            ->assertSee('Culto de março')
            ->assertDontSee('Ensaio Cotia')
            ->call('generate')
            ->assertHasNoErrors();

        $own = AgendaReport::query()->findOrFail($page->get('reportId'));
        $this->assertSame($itapecerica->id, $own->administration_id);
        $this->assertSame(1, $own->revision);

        $ownLink = $links->create($own, $clerk, AgendaReportShareLink::KIND_PREVIEW, $this->regional->id);
        $this->assertNotSame($regionalLink->id, $ownLink->id);
        $this->assertSame($own->id, $links->reportFor($ownLink)->id);
        $this->assertSame($regionalBook->id, $links->reportFor($regionalLink->fresh())->id);
        $this->assertThrows(fn () => $links->revoke($own, $regionalLink->id, $clerk, $this->regional->id), AuthorizationException::class);

        $outsider = $this->user($this->regional, ['visualizar_relatorios']);
        $this->assertFalse($outsider->can('view', $own));
    }

    /**
     * Itapecerica e Cotia na regional, um evento em cada e um secretário de Itapecerica.
     *
     * @return array{0: Administration, 1: Administration, 2: User}
     */
    private function administrations(): array
    {
        $itapecerica = Administration::query()->create(['regional_id' => $this->regional->id, 'name' => 'Itapecerica', 'slug' => 'itapecerica', 'is_active' => true]);
        $cotia = Administration::query()->create(['regional_id' => $this->regional->id, 'name' => 'Cotia', 'slug' => 'cotia', 'is_active' => true]);
        $this->event($this->regional, 'Ensaio Itapecerica', '03-10 19:30')->update(['administration_id' => $itapecerica->id]);
        $this->event($this->regional, 'Ensaio Cotia', '03-11 19:30')->update(['administration_id' => $cotia->id]);

        $clerk = $this->user($this->regional, ['visualizar_evento', 'editar_evento', 'visualizar_relatorios']);
        $clerk->update(['administration_id' => $itapecerica->id]);

        return [$itapecerica, $cotia, $clerk->fresh()];
    }

    public function test_admin_soft_deletes_a_revision_and_the_page_opens_the_previous_one(): void
    {
        $first = $this->generate();
        $second = $this->generate();
        $this->secretary->givePermissionTo('excluir_relatorio_agenda');

        Livewire::actingAs($this->secretary)
            ->test(AgendaReportPage::class)
            ->set('year', $this->year)
            ->assertSet('reportId', $second->id)
            ->assertSeeHtml('aria-labelledby="agenda-report-delete-title"')
            ->assertSee('Excluir a revisão R02 de '.$this->year)
            ->assertDontSeeHtml('id="agenda-report-deleted"')
            ->call('deleteReport', $second->id)
            ->assertHasNoErrors()
            ->assertDispatched('agenda-report-deleted')
            ->assertSet('reportId', $first->id)
            ->assertDontSee('Excluir a revisão R02 de '.$this->year)
            ->assertSeeHtml('id="agenda-report-deleted"')
            ->assertSeeHtml('agenda-report-restore-target');

        $this->assertSoftDeleted('agenda_reports', ['id' => $second->id, 'deleted_by' => $this->secretary->id]);
        $this->assertNotSoftDeleted('agenda_reports', ['id' => $first->id]);
        $this->actingAs($this->secretary)->get(route('secretaria.agenda-report.pdf', $second->id))->assertNotFound();
        $this->actingAs($this->secretary)->get(route('secretaria.agenda-report.preview', $second->id))->assertNotFound();
        $this->assertDatabaseHas('activity_log', [
            'subject_type' => AgendaReport::class,
            'subject_id' => $second->id,
            'event' => 'deleted',
            'description' => 'Relatório da agenda excluído',
            'causer_id' => $this->secretary->id,
        ]);

        $third = $this->generate();
        $this->assertSame(3, $third->revision);
    }

    public function test_approved_revision_needs_a_reason_to_be_deleted(): void
    {
        $report = $this->generate();
        $this->secretary->givePermissionTo('excluir_relatorio_agenda');
        $review = app(AgendaReportReview::class);
        $review->toggleCheck($report, $this->secretary, $this->regional->id);
        $review->approve($report->fresh(), $this->secretary, $this->regional->id);

        $page = Livewire::actingAs($this->secretary)
            ->test(AgendaReportPage::class)
            ->set('year', $this->year)
            ->call('deleteReport', $report->id)
            ->assertHasErrors('deletion_reason')
            ->assertNotDispatched('agenda-report-deleted');

        $this->assertDatabaseHas('agenda_reports', ['id' => $report->id, 'deleted_at' => null]);

        $page->set('deletion_reason', 'Caderno aprovado com o ano errado.')
            ->call('deleteReport', $report->id)
            ->assertHasNoErrors()
            ->assertSet('reportId', null);

        $this->assertSoftDeleted('agenda_reports', [
            'id' => $report->id,
            'deletion_reason' => 'Caderno aprovado com o ano errado.',
        ]);
        $this->assertSame(1, $report->checks()->count());
    }

    public function test_delete_refuses_users_without_the_permission_and_another_regional(): void
    {
        $report = $this->generate();

        Livewire::actingAs($this->secretary)
            ->test(AgendaReportPage::class)
            ->set('year', $this->year)
            ->assertDontSeeHtml('agenda-report-delete')
            ->assertDontSeeHtml('id="agenda-report-deleted"')
            ->call('deleteReport', $report->id)
            ->assertForbidden();

        $reader = $this->user($this->regional, ['visualizar_relatorios']);
        Livewire::actingAs($reader)
            ->test(AgendaReportPage::class)
            ->set('year', $this->year)
            ->assertDontSeeHtml('agenda-report-delete')
            ->call('deleteReport', $report->id)
            ->assertForbidden();

        $neighbor = $this->user($this->other, ['editar_evento', 'visualizar_relatorios', 'excluir_relatorio_agenda']);
        session(['nexus.active_regional_id' => $this->other->id]);
        Livewire::actingAs($neighbor)
            ->test(AgendaReportPage::class)
            ->set('year', $this->year)
            ->call('deleteReport', $report->id)
            ->assertForbidden();

        $this->secretary->givePermissionTo('excluir_relatorio_agenda');
        try {
            app(AgendaReportRemoval::class)->delete($report, $this->secretary, '', $this->other->id, null);
            $this->fail('A exclusão cruzou a regional ativa.');
        } catch (AuthorizationException) {
        }

        $this->assertNotSoftDeleted('agenda_reports', ['id' => $report->id]);
    }

    public function test_deleted_revision_can_be_restored_only_with_the_permission(): void
    {
        $report = $this->generate();
        $review = app(AgendaReportReview::class);
        $review->toggleCheck($report, $this->secretary, $this->regional->id);
        $admin = $this->user($this->regional, ['editar_evento', 'visualizar_relatorios', 'excluir_relatorio_agenda']);
        app(AgendaReportRemoval::class)->delete($report, $admin, '', $this->regional->id, null);

        Livewire::actingAs($this->secretary)
            ->test(AgendaReportPage::class)
            ->set('year', $this->year)
            ->assertDontSeeHtml('id="agenda-report-deleted"')
            ->call('restoreReport', $report->id)
            ->assertForbidden();
        $this->assertSoftDeleted('agenda_reports', ['id' => $report->id]);

        Livewire::actingAs($admin)
            ->test(AgendaReportPage::class)
            ->set('year', $this->year)
            ->assertSeeHtml('id="agenda-report-deleted"')
            ->assertSee('Excluída por '.$admin->name)
            ->call('restoreReport', $report->id)
            ->assertDispatched('agenda-report-restored')
            ->assertDontSeeHtml('id="agenda-report-deleted"')
            ->assertSet('reportId', $report->id)
            ->assertSee('R01');

        $restored = AgendaReport::query()->findOrFail($report->id);
        $this->assertNull($restored->deleted_by);
        $this->assertSame(1, $restored->checks()->count());
        $this->assertDatabaseHas('activity_log', [
            'subject_type' => AgendaReport::class,
            'subject_id' => $report->id,
            'event' => 'restored',
            'causer_id' => $admin->id,
        ]);
    }

    public function test_deleting_the_approved_revision_updates_the_public_approved_link(): void
    {
        $first = $this->generate();
        $review = app(AgendaReportReview::class);
        $review->toggleCheck($first, $this->secretary, $this->regional->id);
        $review->approve($first->fresh(), $this->secretary, $this->regional->id);
        $second = $this->generate();
        $review->toggleCheck($second, $this->secretary, $this->regional->id);
        $review->approve($second->fresh(), $this->secretary, $this->regional->id);

        $links = app(AgendaReportShareLinks::class);
        $approvedLink = $links->create($second, $this->secretary, AgendaReportShareLink::KIND_APPROVED, $this->regional->id);
        $previewLink = $links->create($second, $this->secretary, AgendaReportShareLink::KIND_PREVIEW, $this->regional->id);
        $this->assertSame($second->id, $links->reportFor($approvedLink)?->id);
        $this->assertSame($second->id, $links->reportFor($previewLink)?->id);

        $admin = $this->user($this->regional, ['editar_evento', 'visualizar_relatorios', 'excluir_relatorio_agenda']);
        app(AgendaReportRemoval::class)->delete($second, $admin, 'Aprovada com eventos de outro ano.', $this->regional->id, null);

        $this->assertSame($first->id, $links->reportFor($approvedLink->fresh())?->id);
        $this->assertSame($first->id, $links->reportFor($previewLink->fresh())?->id);
    }

    public function test_administration_book_cannot_be_deleted_from_the_regional_context(): void
    {
        [$itapecerica, , $clerk] = $this->administrations();
        session(['nexus.active_administration_id' => $itapecerica->id]);
        $own = app(AgendaReportBuilder::class)->generate($clerk, $this->regional->id, $this->year, [], $itapecerica->id);

        $admin = User::factory()->create(['regional_id' => $this->regional->id, 'is_super_admin' => true]);
        session()->forget('nexus.active_administration_id');
        Livewire::actingAs($admin)
            ->test(AgendaReportPage::class)
            ->set('year', $this->year)
            ->call('deleteReport', $own->id)
            ->assertForbidden();

        try {
            app(AgendaReportRemoval::class)->delete($own, $admin, '', $this->regional->id, null);
            $this->fail('A exclusão cruzou o caderno da administração.');
        } catch (AuthorizationException) {
        }

        $this->assertNotSoftDeleted('agenda_reports', ['id' => $own->id]);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function generate(array $settings = [], ?User $user = null): AgendaReport
    {
        return app(AgendaReportBuilder::class)->generate($user ?? $this->secretary, $this->regional->id, $this->year, $settings);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function user(Regional $regional, array $permissions): User
    {
        $user = User::factory()->create(['regional_id' => $regional->id]);
        $user->givePermissionTo($permissions);

        return $user;
    }

    private function event(Regional $regional, string $title, string $when): Event
    {
        [$date, $time] = explode(' ', $when);

        return Event::query()->create([
            'regional_id' => $regional->id,
            'title' => $title,
            'starts_at' => $this->year.'-'.$date.' '.$time.':00',
            'ends_at' => $this->year.'-'.$date.' 22:00:00',
            'status' => 'published',
            'is_occurrence' => false,
        ]);
    }
}
