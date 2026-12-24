<?php

namespace Tests\Feature;

use App\Models\BaptismListReport;
use App\Models\BaptismListShareLink;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\User;
use App\Services\BaptismListReportBuilder;
use App\Services\BaptismListReportConfirmation;
use App\Services\BaptismListShareLinks;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class BaptismListPastDatesTest extends TestCase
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

    public function test_draft_drops_past_dates_and_keeps_its_checks(): void
    {
        [$regional, $user, $report] = $this->scenario();
        app(BaptismListReportConfirmation::class)->check($report, $user, $regional->id);
        $this->assertSame(['20/10', '27/10'], $this->dates($report));

        Carbon::setTestNow('2026-10-24 10:00:00');
        $this->actingAs($user)->get(route('secretaria.baptism-list.pdf', $report))->assertOk();

        $report = $report->fresh(['items', 'checks']);
        $this->assertSame(['27/10'], $this->dates($report));
        $this->assertCount(1, $report->checks);
        $this->assertSame(1, Activity::query()->where('event', 'baptism_list_past_dates_removed')->where('subject_id', $report->id)->count());

        $regenerated = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user, true);
        $this->assertSame(['27/10'], $this->dates($regenerated));
    }

    public function test_approved_list_keeps_past_dates(): void
    {
        [$regional, $user, $report] = $this->scenario();
        $confirmation = app(BaptismListReportConfirmation::class);
        $confirmation->check($report, $user, $regional->id);
        $confirmation->approve($report, $user, $regional->id);

        Carbon::setTestNow('2026-10-24 10:00:00');
        $this->actingAs($user)->get(route('secretaria.baptism-list.pdf', $report))->assertOk();

        $report = $report->fresh(['items']);
        $this->assertSame(BaptismListReport::STATUS_READY, $report->status);
        $this->assertSame(['20/10', '27/10'], $this->dates($report));
        $this->assertSame(0, Activity::query()->where('event', 'baptism_list_past_dates_removed')->count());
    }

    public function test_approval_freezes_without_past_dates_and_shared_preview_hides_them(): void
    {
        [$regional, $user, $report] = $this->scenario();
        $confirmation = app(BaptismListReportConfirmation::class);
        $confirmation->check($report, $user, $regional->id);

        Carbon::setTestNow('2026-10-24 10:00:00');
        $links = app(BaptismListShareLinks::class);
        $shared = $links->reportFor($links->create($report, $user, BaptismListShareLink::KIND_PREVIEW, $regional->id));
        $this->assertSame(['27/10'], $this->dates($shared));

        $report->items()->create([
            'section_key' => 'batismos',
            'sort_order' => 99,
            'is_visible' => true,
            'source_type' => 'event',
            'source_id' => null,
            'payload' => ['starts_at' => '2026-10-22T18:30:00+00:00', 'date' => '22/10'],
        ]);

        $approved = $confirmation->approve($report->fresh(), $user, $regional->id);
        $this->assertSame(BaptismListReport::STATUS_READY, $approved->status);
        $this->assertSame(['27/10'], $this->dates($approved->fresh(['items'])));
    }

    /**
     * @return array{0: Regional, 1: User, 2: BaptismListReport}
     */
    private function scenario(): array
    {
        $regional = Regional::query()->create(['name' => 'Regional Datas', 'slug' => 'regional-datas', 'is_active' => true]);
        $user = User::factory()->create(['regional_id' => $regional->id]);
        $user->givePermissionTo(['visualizar_relatorios', 'editar_evento']);
        $this->event($regional, $user, 'Batismo A', '2026-10-20 18:30:00');
        $this->event($regional, $user, 'Batismo B', '2026-10-27 18:30:00');
        $report = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user);

        return [$regional, $user, $report->load(['items'])];
    }

    private function event(Regional $regional, User $user, string $title, string $at): Event
    {
        return Event::query()->create([
            'regional_id' => $regional->id,
            'title' => $title,
            'event_type_id' => EventType::query()->where('slug', 'batismo')->value('id'),
            'starts_at' => Carbon::parse($at),
            'ends_at' => Carbon::parse($at)->addHours(2),
            'status' => 'published',
            'include_on_baptism_list' => true,
            'created_by' => $user->id,
        ]);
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
