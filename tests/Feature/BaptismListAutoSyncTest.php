<?php

namespace Tests\Feature;

use App\Livewire\Secretaria\BaptismListReportPage;
use App\Models\BaptismListReport;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\User;
use App\Services\BaptismListReportBuilder;
use App\Services\BaptismListReportConfirmation;
use App\Services\EventService;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class BaptismListAutoSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-01 10:00:00');
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CcbReferenceDataSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_draft_list_follows_date_change_cancellation_and_removal_and_clears_checks(): void
    {
        [$regional, $user, $event, $report] = $this->scenario();
        app(BaptismListReportConfirmation::class)->check($report, $user, $regional->id);
        $this->assertSame(['20/10'], $this->dates($report));

        $event->update(['starts_at' => Carbon::parse('2026-10-24 18:30:00'), 'ends_at' => Carbon::parse('2026-10-24 20:30:00')]);

        $report = $report->fresh(['items', 'checks']);
        $this->assertSame(['24/10'], $this->dates($report));
        $this->assertCount(0, $report->checks);
        $this->assertSame(1, $report->meta['auto_sync']['checks_cleared']);
        $this->assertSame('Batismo A', $report->meta['auto_sync']['event_title']);
        $this->assertSame(BaptismListReport::STATUS_DRAFT, $report->status);
        $this->assertSame(1, Activity::query()->where('event', 'baptism_list_auto_synced')->where('subject_id', $report->id)->count());

        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSee('Lista atualizada automaticamente em')
            ->assertSee('confira de novo');

        app(EventService::class)->cancel($event->fresh(), $this->superAdmin($regional), 'Mudou');
        $this->assertSame([], $this->dates($report->fresh(['items'])));

        $other = $this->event($regional, $user, 'Batismo B', '2026-10-27 18:30:00');
        $this->assertSame(['27/10'], $this->dates($report->fresh(['items'])));
        $other->delete();
        $this->assertSame([], $this->dates($report->fresh(['items'])));
    }

    public function test_approved_list_other_regional_and_unchanged_content_are_left_alone(): void
    {
        [$regional, $user, $event, $report] = $this->scenario();
        app(BaptismListReportConfirmation::class)->check($report, $user, $regional->id);

        $event->touch();
        $report = $report->fresh(['items', 'checks']);
        $this->assertCount(1, $report->checks);
        $this->assertArrayNotHasKey('auto_sync', $report->meta);

        $report->update(['status' => BaptismListReport::STATUS_READY]);
        $event->update(['starts_at' => Carbon::parse('2026-10-24 18:30:00'), 'ends_at' => Carbon::parse('2026-10-24 20:30:00')]);
        $this->assertSame(['20/10'], $this->dates($report->fresh(['items'])));
        $this->assertSame(BaptismListReport::STATUS_READY, $report->fresh()->status);

        $otherRegional = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra', 'is_active' => true]);
        $otherUser = User::factory()->create(['regional_id' => $otherRegional->id]);
        $otherReport = app(BaptismListReportBuilder::class)->generateOrSync($otherRegional->id, Carbon::parse('2026-10-15'), $otherUser);
        $this->event($regional, $user, 'Batismo C', '2026-10-28 18:30:00');
        $this->assertSame([], $this->dates($otherReport->fresh(['items'])));

        $this->event($regional, $user, 'Fora do boletim', '2026-10-29 18:30:00', false);
        $this->assertSame(0, Activity::query()->where('event', 'baptism_list_auto_synced')->count());
    }

    /**
     * @return array{0: Regional, 1: User, 2: Event, 3: BaptismListReport}
     */
    private function scenario(): array
    {
        $regional = Regional::query()->create(['name' => 'Regional Auto', 'slug' => 'regional-auto', 'is_active' => true]);
        $user = User::factory()->create(['regional_id' => $regional->id]);
        $user->givePermissionTo(['editar_evento', 'visualizar_relatorios']);
        $event = $this->event($regional, $user, 'Batismo A', '2026-10-20 18:30:00');
        $report = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user);

        return [$regional, $user, $event, $report->load(['items'])];
    }

    private function event(Regional $regional, User $user, string $title, string $at, bool $onList = true): Event
    {
        return Event::query()->create([
            'regional_id' => $regional->id,
            'title' => $title,
            'event_type_id' => EventType::query()->where('slug', 'batismo')->value('id'),
            'starts_at' => Carbon::parse($at),
            'ends_at' => Carbon::parse($at)->addHours(2),
            'status' => 'published',
            'include_on_baptism_list' => $onList,
            'created_by' => $user->id,
        ]);
    }

    private function superAdmin(Regional $regional): User
    {
        return User::factory()->create(['regional_id' => $regional->id, 'is_super_admin' => true]);
    }

    /**
     * @return list<string>
     */
    private function dates(BaptismListReport $report): array
    {
        return $report->items->where('section_key', 'batismos')->where('source_type', 'event')
            ->pluck('payload.date')->filter()->values()->all();
    }
}
