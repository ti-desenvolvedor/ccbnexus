<?php

namespace Tests\Feature;

use App\Livewire\Agenda\EventList;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Location;
use App\Models\Regional;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AgendaViewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_views_keep_filters_and_link_the_report_in_the_secretaria(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $regional = Regional::query()->create([
            'name' => 'Regional A',
            'slug' => 'regional-a',
            'is_active' => true,
        ]);
        $user = User::factory()->create([
            'regional_id' => $regional->id,
            'is_super_admin' => true,
        ]);
        $parent = Event::query()->create([
            'regional_id' => $regional->id,
            'title' => 'Serie pai',
            'starts_at' => '2026-09-01 19:00:00',
            'ends_at' => '2026-09-01 21:00:00',
            'status' => 'published',
            'is_occurrence' => false,
            'created_by' => $user->id,
        ]);
        $occurrence = Event::query()->create([
            'regional_id' => $regional->id,
            'title' => 'Ocorrencia de outubro',
            'starts_at' => '2026-10-20 19:00:00',
            'ends_at' => '2026-10-20 21:00:00',
            'status' => 'draft',
            'is_occurrence' => true,
            'parent_event_id' => $parent->id,
            'created_by' => $user->id,
        ]);

        session(['nexus.active_regional_id' => $regional->id]);

        $component = Livewire::actingAs($user)
            ->test(EventList::class)
            ->assertSet('view', 'list')
            ->set('view', 'month')
            ->set('search', 'Ocorrencia')
            ->set('cursor', '2026-10-20')
            ->assertSee('Semana')
            ->assertSee('Lista')
            ->assertSee('Mensal')
            ->assertSee('Anual')
            ->assertSee('Calendário')
            ->assertSee('Agenda')
            ->assertSee('Quadros')
            ->assertSee('Conflitos')
            ->assertDontSee('Tabela')
            ->assertDontSee('Gerar PDF')
            ->assertSee('Relatório na Secretaria')
            ->assertSeeHtml(e(route('secretaria.agenda-report', ['ano' => 2026])))
            ->assertSeeHtml('table-fixed')
            ->assertDontSee('Cancelado')
            ->assertDontSee('Rejeitado')
            ->assertSee('Ocorrencia de outubro')
            ->set('view', 'week')
            ->assertSee('Relatório na Secretaria')
            ->assertSet('search', 'Ocorrencia')
            ->set('view', 'list')
            ->set('listMode', 'series')
            ->set('search', '')
            ->assertDontSee('Anterior')
            ->assertSee('Serie pai')
            ->assertSee('Séries da regional, não o mês.')
            ->set('view', 'agenda')
            ->assertSee('Serie pai')
            ->set('listMode', 'occurrences')
            ->assertDontSee('Gerar PDF');

        $html = $component->html();
        $this->assertStringContainsString('openQuickEdit('.$occurrence->id.')', $html);
        $this->assertStringNotContainsString('openQuickEdit('.$parent->id.')', $html);
    }

    public function test_report_shortcut_only_for_who_can_see_reports(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $regional = Regional::query()->create(['name' => 'Regional A', 'slug' => 'regional-a', 'is_active' => true]);
        Regional::query()->create(['name' => 'Regional B', 'slug' => 'regional-b', 'is_active' => true]);

        Livewire::actingAs(User::factory()->create(['is_super_admin' => true]))
            ->test(EventList::class)
            ->assertSee('Selecione uma regional no topo para sincronizar o calendário')
            ->assertSee('Relatório na Secretaria');

        $viewer = User::factory()->create(['regional_id' => $regional->id]);
        $viewer->givePermissionTo('visualizar_evento');
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($viewer)
            ->test(EventList::class)
            ->assertDontSee('Relatório na Secretaria')
            ->assertDontSee('Gerar PDF');
    }

    public function test_pending_events_are_listed_on_the_calendar_and_agenda(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $regional = Regional::query()->create([
            'name' => 'Regional A',
            'slug' => 'regional-a',
            'is_active' => true,
        ]);
        $user = User::factory()->create([
            'regional_id' => $regional->id,
            'is_super_admin' => true,
        ]);
        Event::query()->create([
            'regional_id' => $regional->id,
            'title' => 'Culto para aprovar',
            'starts_at' => '2026-10-12 19:00:00',
            'ends_at' => '2026-10-12 21:00:00',
            'status' => 'pending_approval',
            'created_by' => $user->id,
        ]);
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)
            ->test(EventList::class)
            ->set('view', 'month')
            ->set('cursor', '2026-10-12')
            ->assertSee('Para aprovar')
            ->assertSee('Culto para aprovar')
            ->assertSee('· Pendente')
            ->set('view', 'agenda')
            ->assertSee('Pendente')
            ->set('view', 'week')
            ->assertSee('· Pendente');
    }

    public function test_past_events_are_muted_and_can_be_hidden_in_every_view(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->travelTo(now()->setDate(2026, 10, 16)->setTime(12, 0));
        $regional = Regional::query()->create(['name' => 'Regional A', 'slug' => 'regional-a', 'is_active' => true]);
        $user = User::factory()->create(['regional_id' => $regional->id, 'is_super_admin' => true]);
        foreach (['Culto antigo' => '2026-10-14', 'Culto futuro' => '2026-10-20'] as $title => $day) {
            Event::query()->create([
                'regional_id' => $regional->id,
                'title' => $title,
                'starts_at' => $day.' 19:00:00',
                'ends_at' => $day.' 21:00:00',
                'status' => 'published',
                'created_by' => $user->id,
            ]);
        }
        session(['nexus.active_regional_id' => $regional->id]);

        $component = Livewire::actingAs($user)
            ->test(EventList::class)
            ->set('view', 'month')
            ->set('cursor', '2026-10-16')
            ->assertSee('Ocultar o que já passou')
            ->assertSee('Culto antigo')
            ->assertSeeHtml('title="Já passou"');

        foreach (['agenda', 'list'] as $view) {
            $component->set('view', $view)
                ->assertSee('Culto antigo')
                ->assertSee('Já passou');
        }

        $component->set('view', 'year')->set('yearChart', 'board')->assertSee('Já passou');

        $component->set('yearChart', 'calendario')->set('hidePast', true);
        foreach (['month', 'week', 'agenda', 'list'] as $view) {
            $component->set('view', $view)
                ->assertDontSee('Culto antigo')
                ->assertDontSee('Já passou');
        }
        $component->set('view', 'agenda')->assertSee('Culto futuro');
    }

    public function test_series_and_type_filters_stay_available_in_every_view(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $regional = Regional::query()->create([
            'name' => 'Regional A',
            'slug' => 'regional-a',
            'is_active' => true,
        ]);
        $user = User::factory()->create([
            'regional_id' => $regional->id,
            'is_super_admin' => true,
        ]);
        $baptism = EventType::query()->create([
            'name' => 'Batismo',
            'slug' => 'batismo',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $youth = EventType::query()->create([
            'name' => 'Mocidade',
            'slug' => 'mocidade',
            'is_active' => true,
            'sort_order' => 2,
        ]);
        Event::query()->create([
            'regional_id' => $regional->id,
            'title' => 'Serie de batismo',
            'event_type_id' => $baptism->id,
            'starts_at' => '2026-10-04 18:30:00',
            'ends_at' => '2026-10-04 20:30:00',
            'status' => 'published',
            'is_occurrence' => false,
            'created_by' => $user->id,
        ]);
        Event::query()->create([
            'regional_id' => $regional->id,
            'title' => 'Serie da mocidade',
            'event_type_id' => $youth->id,
            'starts_at' => '2026-10-11 14:00:00',
            'ends_at' => '2026-10-11 16:00:00',
            'status' => 'published',
            'is_occurrence' => false,
            'created_by' => $user->id,
        ]);
        session(['nexus.active_regional_id' => $regional->id]);

        $component = Livewire::actingAs($user)
            ->test(EventList::class)
            ->set('view', 'month')
            ->assertSee('Ocorrências')
            ->assertSee('Séries')
            ->assertSee('Tipo')
            ->set('listMode', 'series')
            ->set('typeFilter', (string) $baptism->id)
            ->assertSee('Serie de batismo')
            ->assertDontSee('Serie da mocidade')
            ->set('view', 'week')
            ->assertSee('Serie de batismo')
            ->assertDontSee('Serie da mocidade')
            ->assertDontSee('Anterior')
            ->set('view', 'agenda')
            ->assertSee('Serie de batismo')
            ->set('listMode', 'occurrences')
            ->set('typeFilter', '0')
            ->set('cursor', '2026-10-11')
            ->assertSee('Anterior');

        $this->assertSame('agenda', $component->get('view'));
    }

    public function test_year_mural_navigates_by_year_and_opens_month(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $regional = Regional::query()->create([
            'name' => 'Regional A',
            'slug' => 'regional-a',
            'is_active' => true,
        ]);
        $other = Regional::query()->create([
            'name' => 'Regional B',
            'slug' => 'regional-b',
            'is_active' => true,
        ]);
        $user = User::factory()->create([
            'regional_id' => $regional->id,
            'is_super_admin' => true,
        ]);
        Event::query()->create([
            'regional_id' => $regional->id,
            'title' => 'Evento de junho',
            'starts_at' => '2026-06-15 19:00:00',
            'ends_at' => '2026-06-15 21:00:00',
            'status' => 'published',
            'is_occurrence' => false,
            'created_by' => $user->id,
        ]);
        Event::query()->create([
            'regional_id' => $other->id,
            'title' => 'Evento de outra regional nao',
            'starts_at' => '2026-06-15 19:00:00',
            'ends_at' => '2026-06-15 21:00:00',
            'status' => 'published',
            'is_occurrence' => false,
            'created_by' => $user->id,
        ]);
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)
            ->test(EventList::class)
            ->set('cursor', '2026-06-15')
            ->call('setView', 'year')
            ->assertSet('view', 'year')
            ->assertSet('listMode', 'occurrences')
            ->assertDontSee('Gerar PDF')
            ->assertSee('Relatório na Secretaria')
            ->assertDontSeeHtml('>Séries</button>')
            ->assertSee('2026')
            ->assertSee('Calendário')
            ->assertSee('Agenda')
            ->assertSee('Quadros')
            ->assertSee('Conflitos')
            ->assertSee('Cronograma')
            ->assertSee('Planejamento')
            ->assertDontSee('Tabela')
            ->assertDontSee('Avançado')
            ->assertDontSee('Trello')
            ->assertSee('Evento de junho')
            ->assertDontSee('Evento de outra regional nao')
            ->assertSeeHtml('aria-label="Calendário anual"')
            ->call('setDisplayMode', 'board')
            ->assertSet('yearChart', 'board')
            ->assertSeeHtml('aria-label="Quadros anuais por mês"')
            ->call('setDisplayMode', 'calendario')
            ->assertSet('yearChart', 'calendario')
            ->assertSeeHtml('aria-label="Calendário anual"')
            ->assertSeeHtml('>1</span>')
            ->assertSee('evento no ano')
            ->assertSee('dia com agenda')
            ->assertSeeHtml('aria-label="1 evento em 2026-06-15"')
            ->call('openDay', '2026-06-15')
            ->assertSet('view', 'agenda')
            ->assertSet('cursor', '2026-06-15')
            ->assertSee('Evento de junho')
            ->call('setDisplayMode', 'calendario')
            ->assertSet('view', 'month')
            ->assertSee('Modo de vista')
            ->call('setDisplayMode', 'table')
            ->assertSet('view', 'list')
            ->assertSee('Evento de junho')
            ->call('setView', 'month')
            ->call('setDisplayMode', 'gantt')
            ->assertSet('view', 'month')
            ->assertSet('yearChart', 'gantt')
            ->assertSeeHtml('aria-label="Conflitos de horário no mesmo local"')
            ->assertSee('Nenhum conflito neste ano')
            ->call('setDisplayMode', 'cronograma')
            ->assertSet('view', 'month')
            ->assertSet('yearChart', 'cronograma')
            ->assertSeeHtml('aria-label="Cronograma anual"')
            ->assertSee('Evento de junho')
            ->call('setDisplayMode', 'planejamento')
            ->assertSet('view', 'month')
            ->assertSet('yearChart', 'planejamento')
            ->assertSeeHtml('aria-label="Planejamento anual em Gantt"')
            ->assertSee('Evento de junho')
            ->call('setDisplayMode', 'board')
            ->assertSet('view', 'month')
            ->assertSeeHtml('aria-label="Quadros anuais por mês"')
            ->call('setView', 'year')
            ->assertSet('view', 'year')
            ->assertSet('yearChart', 'board')
            ->call('nextPeriod')
            ->assertSet('cursor', '2027-01-01')
            ->assertSee('2027')
            ->call('previousPeriod')
            ->assertSet('cursor', '2026-01-01')
            ->call('openMonth', '2026-06-01')
            ->assertSet('view', 'month')
            ->assertSet('cursor', '2026-06-01')
            ->assertSee('Evento de junho')
            ->assertDontSee('Evento de outra regional nao');
    }

    public function test_agenda_view_paginates_days_in_footer(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $regional = Regional::query()->create([
            'name' => 'Regional A',
            'slug' => 'regional-a',
            'is_active' => true,
        ]);
        $user = User::factory()->create([
            'regional_id' => $regional->id,
            'is_super_admin' => true,
        ]);
        for ($day = 1; $day <= 10; $day++) {
            Event::query()->create([
                'regional_id' => $regional->id,
                'title' => sprintf('Evento D%02d', $day),
                'starts_at' => sprintf('2027-02-%02d 19:00:00', $day),
                'ends_at' => sprintf('2027-02-%02d 21:00:00', $day),
                'status' => 'published',
                'created_by' => $user->id,
            ]);
        }
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)
            ->test(EventList::class)
            ->set('view', 'agenda')
            ->set('cursor', '2027-02-01')
            ->assertSee('fevereiro 2027')
            ->assertSee('Dias 1–7 de 10 com eventos')
            ->assertSee('página 1 de 2')
            ->assertSee('Evento D01')
            ->assertDontSee('Evento D08')
            ->call('gotoAgendaPage', 2)
            ->assertSee('Dias 8–10 de 10 com eventos')
            ->assertSee('Evento D08')
            ->assertDontSee('Evento D01');
    }

    public function test_list_shows_the_whole_year_and_filters_by_period(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $regional = Regional::query()->create(['name' => 'Regional A', 'slug' => 'regional-a', 'is_active' => true]);
        $other = Regional::query()->create(['name' => 'Regional B', 'slug' => 'regional-b', 'is_active' => true]);
        $user = User::factory()->create(['regional_id' => $regional->id, 'is_super_admin' => true]);
        foreach ([
            'Maria Rosa fevereiro' => [$regional, '2026-02-10'],
            'Maria Rosa novembro' => [$regional, '2026-11-20'],
            'Maria Rosa ano seguinte' => [$regional, '2027-01-05'],
            'Maria Rosa outra regional' => [$other, '2026-03-01'],
        ] as $title => [$owner, $day]) {
            Event::query()->create([
                'regional_id' => $owner->id,
                'title' => $title,
                'starts_at' => $day.' 19:00:00',
                'ends_at' => $day.' 21:00:00',
                'status' => 'published',
                'created_by' => $user->id,
            ]);
        }
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)
            ->test(EventList::class)
            ->set('cursor', '2026-06-15')
            ->call('setView', 'list')
            ->set('search', 'maria rosa')
            ->assertSee('Maria Rosa fevereiro')
            ->assertSee('Maria Rosa novembro')
            ->assertDontSee('Maria Rosa ano seguinte')
            ->assertDontSee('Maria Rosa outra regional')
            ->assertSeeHtml('title="Duplicar"')
            ->assertSeeHtml('<span class="sr-only xl:not-sr-only">Duplicar</span>')
            ->set('dateFrom', '2026-11-01')
            ->set('dateUntil', '2027-01-31')
            ->assertSee('01/11/2026 a 31/01/2027')
            ->assertDontSee('Maria Rosa fevereiro')
            ->assertSee('Maria Rosa novembro')
            ->assertSee('Maria Rosa ano seguinte')
            ->assertDontSee('Maria Rosa outra regional')
            ->set('dateUntil', '2026-10-01')
            ->assertSee('anterior a')
            ->assertSee('Maria Rosa fevereiro')
            ->assertDontSee('Maria Rosa ano seguinte')
            ->set('dateUntil', '2027-12-31')
            ->assertSee('no máximo 1 ano')
            ->call('clearPeriod')
            ->assertSet('dateFrom', '')
            ->set('dateFrom', '2026-03-01')
            ->assertSee('01/03/2026 a 31/12/2026')
            ->assertSee('Maria Rosa novembro')
            ->assertDontSee('Maria Rosa fevereiro')
            ->call('nextPeriod')
            ->assertSet('cursor', '2027-01-01')
            ->assertSet('dateFrom', '')
            ->assertSee('Maria Rosa ano seguinte')
            ->assertDontSee('Maria Rosa novembro');
    }

    public function test_calendar_can_switch_to_fifteen_day_span(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $regional = Regional::query()->create([
            'name' => 'Regional A',
            'slug' => 'regional-a',
            'is_active' => true,
        ]);
        $user = User::factory()->create([
            'regional_id' => $regional->id,
            'is_super_admin' => true,
        ]);
        Event::query()->create([
            'regional_id' => $regional->id,
            'title' => 'No meio da quinzena',
            'starts_at' => '2026-06-10 19:00:00',
            'ends_at' => '2026-06-10 21:00:00',
            'status' => 'published',
            'created_by' => $user->id,
        ]);
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)
            ->test(EventList::class)
            ->set('view', 'week')
            ->set('cursor', '2026-06-01')
            ->assertSee('Semana')
            ->assertSee('15 dias')
            ->call('setCalSpan', 15)
            ->assertSet('calSpan', 15)
            ->assertSee('No meio da quinzena')
            ->assertSeeHtml('Calendário de eventos (15 dias)');
    }

    public function test_year_conflicts_only_same_location_or_room(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $regional = Regional::query()->create([
            'name' => 'Regional A',
            'slug' => 'regional-a',
            'is_active' => true,
        ]);
        $user = User::factory()->create([
            'regional_id' => $regional->id,
            'is_super_admin' => true,
        ]);
        $casaA = Location::query()->create([
            'regional_id' => $regional->id,
            'name' => 'Casa A',
        ]);
        $casaB = Location::query()->create([
            'regional_id' => $regional->id,
            'name' => 'Casa B',
        ]);
        Event::query()->create([
            'regional_id' => $regional->id,
            'location_id' => $casaA->id,
            'title' => 'Culto A1',
            'starts_at' => '2026-06-15 19:00:00',
            'ends_at' => '2026-06-15 21:00:00',
            'status' => 'published',
            'created_by' => $user->id,
        ]);
        Event::query()->create([
            'regional_id' => $regional->id,
            'location_id' => $casaA->id,
            'title' => 'Ensaio A2',
            'starts_at' => '2026-06-15 20:00:00',
            'ends_at' => '2026-06-15 22:00:00',
            'status' => 'published',
            'created_by' => $user->id,
        ]);
        Event::query()->create([
            'regional_id' => $regional->id,
            'location_id' => $casaB->id,
            'title' => 'Culto B paralelo',
            'starts_at' => '2026-06-15 19:30:00',
            'ends_at' => '2026-06-15 21:30:00',
            'status' => 'published',
            'created_by' => $user->id,
        ]);
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)
            ->test(EventList::class)
            ->set('cursor', '2026-06-15')
            ->call('setView', 'year')
            ->call('setDisplayMode', 'gantt')
            ->assertSee('1 conflito')
            ->assertSee('Culto A1')
            ->assertSee('Ensaio A2')
            ->assertSee('Casa A')
            ->assertDontSee('Culto B paralelo')
            ->assertSeeHtml('CONFLITO');
    }
}
