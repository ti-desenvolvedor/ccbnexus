<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRoleAssignment;
use App\Models\EventRoleTemplate;
use App\Models\Regional;
use App\Models\User;
use App\Services\Agenda\AgendaSeriesSummary;
use App\Services\Agenda\RecurrenceHorizon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RegionalEmbuArtesAgenda2026Seeder;
use Database\Seeders\RegionalEmbuArtesAgenda2027Seeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgendaEmbuArtes2027SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_2027_renames_keep_2026_history_and_do_not_invent_santa_ceia(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CcbReferenceDataSeeder::class);
        User::factory()->create(['is_super_admin' => true]);
        $this->seed(RegionalEmbuArtesAgenda2026Seeder::class);
        $this->seed(RegionalEmbuArtesAgenda2027Seeder::class);
        $this->seed(RegionalEmbuArtesAgenda2027Seeder::class);

        $regional = Regional::query()->where('slug', 'embu-das-artes')->firstOrFail();

        $rma2026 = Event::query()
            ->where('regional_id', $regional->id)
            ->where('is_occurrence', false)
            ->where('meta->excel_key', 'rma-ea')
            ->firstOrFail();
        $this->assertSame('RMA - EA - Central', $rma2026->title);
        $this->assertSame('2026-12-31', $rma2026->recurrence_until?->toDateString());
        $this->assertFalse(
            Event::query()
                ->where('parent_event_id', $rma2026->id)
                ->where('starts_at', '>=', '2027-01-01')
                ->where('status', '!=', 'cancelled')
                ->exists()
        );

        $rla = Event::query()
            ->where('regional_id', $regional->id)
            ->where('is_occurrence', false)
            ->where('meta->excel_key', '2027-rla-ea')
            ->firstOrFail();
        $this->assertSame('RLA - Reunião do Ministério e Administração - EA - Central', $rla->title);
        $this->assertSame('2027-01-21', $rla->starts_at->toDateString());
        $this->assertSame('rla', $rla->eventType?->slug);

        $its = Event::query()
            ->where('regional_id', $regional->id)
            ->where('meta->excel_key', '2027-rla-its')
            ->where('is_occurrence', false)
            ->firstOrFail();
        $this->assertSame('2027-01-26', $its->starts_at->toDateString());
        $this->assertTrue(
            Event::query()
                ->where(function ($query) use ($its) {
                    $query->whereKey($its->id)->orWhere('parent_event_id', $its->id);
                })
                ->whereDate('starts_at', '2027-04-27')
                ->exists()
        );
        $this->assertFalse(
            Event::query()
                ->where('regional_id', $regional->id)
                ->where('title', 'like', 'RLA - Reunião do Ministério e Administração - ITS%')
                ->where('starts_at', '<', '2027-01-01')
                ->exists()
        );

        $angela = Event::query()
            ->where('regional_id', $regional->id)
            ->where('meta->excel_key', '2027-jovens-angela')
            ->where('is_occurrence', false)
            ->firstOrFail();
        $this->assertSame('2027-04-17', $angela->starts_at->toDateString());

        $cipo = Event::query()
            ->where('regional_id', $regional->id)
            ->where('is_occurrence', false)
            ->where('status', 'published')
            ->whereIn('meta->excel_key', ['2027-batismo-eg-cipo-abr', '2027-batismo-eg-cipo-out'])
            ->orderBy('starts_at')
            ->get();
        $this->assertSame(
            ['2027-04-03', '2027-10-09'],
            $cipo->map(fn (Event $event) => $event->starts_at->toDateString())->all(),
        );

        $santa = Event::query()
            ->where('regional_id', $regional->id)
            ->where('meta->excel_key', 'santa-ceia-ea')
            ->where('is_occurrence', false)
            ->firstOrFail();
        $this->assertSame('published', $santa->status);
        $this->assertSame('2026-12-31', $santa->recurrence_until?->toDateString());
        $this->assertFalse(
            Event::query()
                ->where('regional_id', $regional->id)
                ->whereHas('eventType', fn ($query) => $query->where('slug', 'santa-ceia'))
                ->where('starts_at', '>=', '2027-01-01')
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->exists()
        );

        app(RecurrenceHorizon::class)->extendOpenSeries($regional->id);
        $this->assertSame('2026-12-31', $rma2026->fresh()->recurrence_until?->toDateString());
        $this->assertSame('2026-12-31', $santa->fresh()->recurrence_until?->toDateString());
        $this->assertFalse(
            Event::query()
                ->where('parent_event_id', $rma2026->id)
                ->where('starts_at', '>=', '2027-01-01')
                ->exists()
        );

        $summary = app(AgendaSeriesSummary::class)->compose(2027);
        $titles = collect($summary['series'])->flatMap(fn (array $block) => collect($block['events'])->pluck('title'));
        $this->assertTrue($titles->contains('RLA - Reunião do Ministério e Administração - EA - Central'));
        $this->assertFalse($titles->contains('RMA - EA - Central'));
        $this->assertFalse($titles->contains(fn (string $title) => str_contains($title, 'Santa Ceia')));

        $other = Regional::query()->create([
            'name' => 'Outra Regional',
            'slug' => 'outra-regional-2027',
            'is_active' => true,
        ]);
        $this->assertSame(
            0,
            Event::query()->where('regional_id', $other->id)->where('meta->calendar_year_source', 2027)->count(),
        );

        $this->travelBack();
    }

    public function test_reseeding_keeps_assignments_on_occurrences_that_stay_valid(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CcbReferenceDataSeeder::class);
        User::factory()->create(['is_super_admin' => true]);
        $this->seed(RegionalEmbuArtesAgenda2026Seeder::class);

        $regional = Regional::query()->where('slug', 'embu-das-artes')->firstOrFail();
        $parent = Event::query()
            ->where('regional_id', $regional->id)
            ->where('is_occurrence', false)
            ->where('meta->excel_key', 'batismo-its-marilu')
            ->firstOrFail();
        $december = Event::query()
            ->where('parent_event_id', $parent->id)
            ->whereDate('starts_at', '2026-12-12')
            ->firstOrFail();
        $template = EventRoleTemplate::query()->where('slug', 'atende')->firstOrFail();
        EventRoleAssignment::query()->create([
            'event_id' => $december->id,
            'event_role_template_id' => $template->id,
            'assignee_label' => 'Ancião da escala',
        ]);

        // Ocorrência de 2027 criada pelo horizonte antigo em produção: tem de sair.
        $leaked = Event::query()->create(array_merge(
            $december->only(['regional_id', 'title', 'event_type_id', 'location_id', 'status', 'created_by', 'meta']),
            [
                'starts_at' => '2027-02-13 18:30:00',
                'ends_at' => '2027-02-13 20:30:00',
                'parent_event_id' => $parent->id,
                'is_occurrence' => true,
            ],
        ));

        $this->seed(RegionalEmbuArtesAgenda2027Seeder::class);
        $this->seed(RegionalEmbuArtesAgenda2026Seeder::class);
        $this->seed(RegionalEmbuArtesAgenda2027Seeder::class);

        $this->assertNotNull(Event::query()->find($december->id));
        $this->assertTrue(
            EventRoleAssignment::query()
                ->where('event_id', $december->id)
                ->where('assignee_label', 'Ancião da escala')
                ->exists()
        );
        $this->assertNull(Event::query()->find($leaked->id));
        $this->assertSame(
            1,
            Event::query()->where('parent_event_id', $parent->id)->whereDate('starts_at', '2026-12-12')->count(),
        );

        $this->travelBack();
    }
}
