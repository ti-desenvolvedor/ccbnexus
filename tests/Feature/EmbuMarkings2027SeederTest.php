<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventType;
use App\Models\Location;
use App\Models\Regional;
use App\Models\User;
use App\Services\SlugService;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\Concerns\SeedsEmbuAgendaSeries;
use Database\Seeders\EmbuMarkings2027Seeder;
use Database\Seeders\RegionalEmbuArtesAgenda2027Seeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmbuMarkings2027SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_printed_weekday_matches_every_marking_date(): void
    {
        $days = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];
        $rows = require database_path('seeders/data/embu_markings_2027_jan_abr.php');

        $this->assertCount(44, $rows);
        foreach ($rows as $row) {
            $this->assertSame($row['dia'], $days[Carbon::parse($row['on'])->dayOfWeek], $row['on'].' '.$row['place']);
        }
    }

    public function test_markings_update_or_create_events_with_attendant_and_are_idempotent(): void
    {
        $this->travelTo('2026-12-15 10:00:00');
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CcbReferenceDataSeeder::class);
        User::factory()->create(['is_super_admin' => true]);
        $this->seed(RegionalEmbuArtesAgenda2027Seeder::class);

        $embu = Regional::query()->where('slug', 'embu-das-artes')->firstOrFail();
        $other = Regional::query()->create(['name' => 'Outra Regional', 'slug' => 'outra', 'is_active' => true]);
        $otherLocation = Location::query()->create([
            'name' => 'São Lourenço da Serra - Central',
            'city' => 'São Lourenço da Serra',
            'regional_id' => $other->id,
        ]);
        $batismo = EventType::query()->where('slug', 'batismo')->firstOrFail();
        $foreign = Event::query()->create([
            'regional_id' => $other->id,
            'title' => 'Batismo fora da regional',
            'event_type_id' => $batismo->id,
            'location_id' => $otherLocation->id,
            'starts_at' => '2027-01-03 18:00:00',
            'ends_at' => '2027-01-03 20:00:00',
            'status' => 'published',
        ]);

        $this->seed(EmbuMarkings2027Seeder::class);
        $count = Event::query()->count();
        $this->seed(EmbuMarkings2027Seeder::class);
        $this->assertSame($count, Event::query()->count());

        $locations = (new class
        {
            use SeedsEmbuAgendaSeries;

            /** @return array<string, int> */
            public function map(Regional $regional): array
            {
                return $this->seedLocations($regional, app(SlugService::class));
            }
        })->map($embu);

        $rows = require database_path('seeders/data/embu_markings_2027_jan_abr.php');
        foreach ($rows as $row) {
            $events = Event::query()
                ->with('roleAssignments.roleTemplate')
                ->where('regional_id', $embu->id)
                ->where('location_id', $locations[$row['location_key']])
                ->where('starts_at', $row['on'].' '.$row['time'].':00')
                ->whereHas('eventType', fn ($q) => $q->where('slug', $row['type']))
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->get();

            $this->assertCount(1, $events, $row['on'].' '.$row['place']);
            $event = $events->first();
            $atende = $event->roleAssignments->first(fn ($a) => $a->roleTemplate?->slug === 'atende');
            $this->assertSame($row['anciao'], $atende?->assignee_label, $row['on'].' '.$row['place']);
            if ($row['libras'] ?? false) {
                $this->assertTrue($event->has_libras, $row['on'].' '.$row['place']);
            }
        }

        // Série SLS é às 18:00; o PDF marca 18:30. O pai (03/01) só muda de
        // horário e continua publicado; a ocorrência de 07/03 sai e fica o avulso.
        $slsParent = Event::query()
            ->where('regional_id', $embu->id)
            ->where('meta->excel_key', '2027-batismo-sls-central')
            ->where('is_occurrence', false)
            ->firstOrFail();
        $this->assertSame('published', $slsParent->status);
        $this->assertSame('2027-01-03 18:30', $slsParent->starts_at->format('Y-m-d H:i'));
        $this->assertSame(0, Event::query()
            ->where('parent_event_id', $slsParent->id)
            ->where('starts_at', '>', '2027-05-01')
            ->where('status', 'cancelled')
            ->count());

        $slsMarch = Event::query()
            ->where('parent_event_id', $slsParent->id)
            ->where('starts_at', '2027-03-07 18:00:00')
            ->firstOrFail();
        $this->assertSame('cancelled', $slsMarch->status);
        $this->assertFalse($slsMarch->include_on_baptism_list);

        // A série de Cipó-Guaçu é no 1º sábado de abril; a sexta 26/03 não tem evento.
        $this->assertTrue(
            Event::query()
                ->where('regional_id', $embu->id)
                ->where('meta->marking_key', 'marcacao-2027-batismo-2027-03-26-eg-cipo') // gitleaks:allow
                ->where('status', 'published')
                ->exists()
        );

        $foreign->refresh();
        $this->assertSame('published', $foreign->status);
        $this->assertSame('2027-01-03 18:00', $foreign->starts_at->format('Y-m-d H:i'));
        $this->assertSame(0, $foreign->roleAssignments()->count());
    }
}
