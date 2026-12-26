<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Regional;
use App\Models\User;
use App\Models\WhatsAppNotice;
use App\Models\WhatsAppNoticeTemplate;
use App\Services\WhatsAppNoticeQueueCriteria;
use App\Services\WhatsAppNoticeQueueQuery;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppNoticeQueueQueryTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_hides_past_unique_events(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 12:00:00', config('app.timezone')));
        [$regional, $user] = $this->actor();
        $this->event($regional, 'Ja terminou', [
            'starts_at' => '2026-12-20 19:00:00',
            'ends_at' => '2026-12-20 21:00:00',
        ]);
        $this->event($regional, 'Ainda vale', [
            'starts_at' => '2026-12-27 19:00:00',
            'ends_at' => '2026-12-27 21:00:00',
        ]);

        $titles = $this->titles($user, $regional, new WhatsAppNoticeQueueCriteria);

        $this->assertSame(['Ainda vale'], $titles);
    }

    public function test_include_past_lists_finished_unique_events(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 12:00:00', config('app.timezone')));
        [$regional, $user] = $this->actor();
        $this->event($regional, 'Ja terminou', [
            'starts_at' => '2026-12-20 19:00:00',
            'ends_at' => '2026-12-20 21:00:00',
        ]);

        $titles = $this->titles($user, $regional, new WhatsAppNoticeQueueCriteria(hidePast: false));

        $this->assertSame(['Ja terminou'], $titles);
    }

    public function test_open_series_with_past_first_date_stays_listed(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 12:00:00', config('app.timezone')));
        [$regional, $user] = $this->actor();
        $series = $this->event($regional, 'Serie aberta', [
            'starts_at' => '2026-01-05 19:00:00',
            'ends_at' => '2026-01-05 21:00:00',
            'recurrence_frequency' => 'weekly',
            'recurrence_until' => null,
        ]);
        $this->event($regional, 'Serie encerrada', [
            'starts_at' => '2026-01-05 19:00:00',
            'ends_at' => '2026-01-05 21:00:00',
            'recurrence_frequency' => 'weekly',
            'recurrence_until' => '2026-06-30',
        ]);
        Event::query()->create([
            'regional_id' => $regional->id,
            'parent_event_id' => $series->id,
            'is_occurrence' => true,
            'title' => 'Serie aberta',
            'starts_at' => '2026-12-28 19:00:00',
            'ends_at' => '2026-12-28 21:00:00',
            'status' => 'published',
            'attendance_mode' => 'in_person',
            'whatsapp_enabled' => true,
        ]);

        $page = app(WhatsAppNoticeQueueQuery::class)->paginate(
            $user,
            $regional->id,
            new WhatsAppNoticeQueueCriteria,
            20,
        );

        $this->assertSame(['Serie aberta'], $page->pluck('title')->all());
        $this->assertSame('2026-12-28 19:00:00', Carbon::parse($page->first()->next_open_starts_at)->format('Y-m-d H:i:s'));
    }

    public function test_series_without_future_occurrence_is_hidden_even_if_until_is_later(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 12:00:00', config('app.timezone')));
        [$regional, $user] = $this->actor();
        $series = $this->event($regional, 'Serie sem data futura', [
            'starts_at' => '2026-01-07 19:30:00',
            'ends_at' => '2026-01-07 21:30:00',
            'recurrence_frequency' => 'monthly_nth',
            'recurrence_until' => '2026-12-31',
        ]);
        Event::query()->create([
            'regional_id' => $regional->id,
            'parent_event_id' => $series->id,
            'is_occurrence' => true,
            'title' => 'Serie sem data futura',
            'starts_at' => '2026-12-02 19:30:00',
            'ends_at' => '2026-12-02 21:30:00',
            'status' => 'published',
            'attendance_mode' => 'in_person',
            'whatsapp_enabled' => true,
        ]);

        $this->assertSame([], $this->titles($user, $regional, new WhatsAppNoticeQueueCriteria));
        $this->assertSame(
            ['Serie sem data futura'],
            $this->titles($user, $regional, new WhatsAppNoticeQueueCriteria(hidePast: false)),
        );
    }

    public function test_sent_filter_uses_latest_notice(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 12:00:00', config('app.timezone')));
        [$regional, $user] = $this->actor();
        $template = $this->template();
        $pending = $this->event($regional, 'Pendente', [
            'starts_at' => '2026-12-27 19:00:00',
            'ends_at' => '2026-12-27 21:00:00',
        ]);
        $sent = $this->event($regional, 'Ja enviado', [
            'starts_at' => '2026-12-28 19:00:00',
            'ends_at' => '2026-12-28 21:00:00',
        ]);
        $resent = $this->event($regional, 'Novo rascunho', [
            'starts_at' => '2026-12-29 19:00:00',
            'ends_at' => '2026-12-29 21:00:00',
        ]);

        $this->notice($pending, $template, WhatsAppNotice::STATUS_DRAFT);
        $this->notice($sent, $template, WhatsAppNotice::STATUS_SENT_MANUAL, $user);
        $this->notice($resent, $template, WhatsAppNotice::STATUS_SENT_MANUAL, $user);
        $this->notice($resent, $template, WhatsAppNotice::STATUS_DRAFT);

        $query = app(WhatsAppNoticeQueueQuery::class);

        $this->assertSame(
            ['Pendente', 'Novo rascunho'],
            $this->titles($user, $regional, new WhatsAppNoticeQueueCriteria(sendStatus: WhatsAppNoticeQueueCriteria::SEND_PENDING)),
        );
        $this->assertSame(
            ['Ja enviado'],
            $this->titles($user, $regional, new WhatsAppNoticeQueueCriteria(sendStatus: WhatsAppNoticeQueueCriteria::SEND_SENT)),
        );
        $this->assertEqualsCanonicalizing(
            ['Pendente', 'Ja enviado', 'Novo rascunho'],
            $query->eventsQuery($user, $regional->id, new WhatsAppNoticeQueueCriteria)->pluck('title')->all(),
        );
    }

    public function test_other_regional_and_cancelled_events_are_not_listed(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 12:00:00', config('app.timezone')));
        [$home, $user] = $this->actor();
        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-wa-queue', 'is_active' => true]);
        $this->event($home, 'Da casa', [
            'starts_at' => '2026-12-27 19:00:00',
            'ends_at' => '2026-12-27 21:00:00',
        ]);
        $this->event($home, 'Cancelado', [
            'starts_at' => '2026-12-27 19:00:00',
            'ends_at' => '2026-12-27 21:00:00',
            'status' => 'cancelled',
        ]);
        $this->event($other, 'De outra regional', [
            'starts_at' => '2026-12-27 19:00:00',
            'ends_at' => '2026-12-27 21:00:00',
        ]);

        $titles = $this->titles($user, $home, new WhatsAppNoticeQueueCriteria);

        $this->assertSame(['Da casa'], $titles);
    }

    /**
     * @return array{0: Regional, 1: User}
     */
    protected function actor(): array
    {
        $regional = Regional::query()->create(['name' => 'Embu', 'slug' => 'embu-wa-queue-'.uniqid(), 'is_active' => true]);
        $user = User::factory()->create([
            'regional_id' => $regional->id,
            'is_super_admin' => true,
        ]);

        return [$regional, $user];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function event(Regional $regional, string $title, array $overrides): Event
    {
        return Event::query()->create(array_merge([
            'regional_id' => $regional->id,
            'title' => $title,
            'status' => 'published',
            'attendance_mode' => 'in_person',
            'whatsapp_enabled' => true,
        ], $overrides));
    }

    protected function template(): WhatsAppNoticeTemplate
    {
        return WhatsAppNoticeTemplate::query()->create([
            'name' => 'Modelo',
            'slug' => 'wa-queue-'.uniqid(),
            'body' => '*{event_title}*',
            'is_active' => true,
            'is_default' => false,
        ]);
    }

    protected function notice(Event $event, WhatsAppNoticeTemplate $template, string $status, ?User $sender = null): WhatsAppNotice
    {
        return WhatsAppNotice::query()->create([
            'event_id' => $event->id,
            'template_id' => $template->id,
            'regional_id' => $event->regional_id,
            'title' => $event->title,
            'body_final' => 'Texto',
            'status' => $status,
            'sent_at' => $status === WhatsAppNotice::STATUS_SENT_MANUAL ? now() : null,
            'sent_by' => $status === WhatsAppNotice::STATUS_SENT_MANUAL ? $sender?->id : null,
        ]);
    }

    /**
     * @return list<string>
     */
    protected function titles(User $user, Regional $regional, WhatsAppNoticeQueueCriteria $criteria): array
    {
        return app(WhatsAppNoticeQueueQuery::class)
            ->eventsQuery($user, $regional->id, $criteria)
            ->pluck('title')
            ->all();
    }
}
