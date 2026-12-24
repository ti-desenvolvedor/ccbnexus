<?php

namespace Tests\Feature;

use App\Livewire\Secretaria\BaptismListReportPage;
use App\Mail\BaptismListAnnotationAlertMail;
use App\Models\BaptismListReport;
use App\Models\BaptismListReportAnnotation;
use App\Models\BaptismListShareLink;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\SystemMessageRecipient;
use App\Models\User;
use App\Services\BaptismListReportBuilder;
use App\Services\BaptismListShareLinks;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class BaptismListAnnotationTest extends TestCase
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

    public function test_logged_in_verifier_points_an_adjustment_on_the_sheet(): void
    {
        [$regional, , $report, $link] = $this->bulletin();
        $verifier = $this->verifier($regional);

        $this->actingAs($verifier)->get($link->url())
            ->assertOk()
            ->assertSee('id="shared-annotate-toggle"', false)
            ->assertSee('<dialog id="shared-dialog-annotate"', false);

        $this->post(route('baptism-list.shared.annotate', $link->token), [
            'report' => $report->id,
            'page' => 0,
            'x' => '42.5',
            'y' => '18.25',
            'section' => 'batismos',
            'body' => 'O horário do batismo de 20/10 é 19:00.',
        ])->assertRedirect($link->url())->assertSessionHas('shared_status');

        $note = BaptismListReportAnnotation::query()->sole();
        $this->assertSame($report->id, $note->baptism_list_report_id);
        $this->assertSame($verifier->id, $note->user_id);
        $this->assertSame('batismos', $note->section_key);
        $this->assertEqualsWithDelta(42.5, $note->x_pct, 0.001);
        $this->assertDatabaseHas('activity_log', ['event' => 'annotation_created', 'subject_id' => $report->id]);

        $this->get($link->url())
            ->assertSee('O horário do batismo de 20/10 é 19:00.')
            ->assertSee('data-x="42.5"', false)
            ->assertSee('id="shared-notes-toggle"', false)
            ->assertSee('Batismos');
    }

    public function test_invalid_annotation_is_rejected_and_reopens_the_dialog(): void
    {
        [$regional, , $report, $link] = $this->bulletin();
        $this->actingAs($this->verifier($regional));

        $this->post(route('baptism-list.shared.annotate', $link->token), [
            'report' => $report->id, 'page' => 0, 'x' => 10, 'y' => 10, 'body' => '',
        ])->assertRedirect($link->url())->assertSessionHasErrors('annotation');

        $this->post(route('baptism-list.shared.annotate', $link->token), [
            'report' => $report->id, 'page' => 0, 'x' => 140, 'y' => 10, 'body' => 'Fora da folha',
        ])->assertSessionHasErrors('annotation');

        $this->post(route('baptism-list.shared.annotate', $link->token), [
            'report' => $report->id, 'page' => 0, 'x' => 10, 'y' => 10, 'section' => '"><script>', 'body' => 'Seção estranha',
        ])->assertSessionHasErrors('annotation');

        $this->assertDatabaseCount('baptism_list_report_annotations', 0);
        $this->followingRedirects()
            ->post(route('baptism-list.shared.annotate', $link->token), ['report' => $report->id, 'page' => 0, 'x' => 10, 'y' => 10, 'body' => ''])
            ->assertSee('data-reopen', false);
    }

    public function test_guests_point_adjustments_with_their_name_without_seeing_author_names(): void
    {
        Mail::fake();
        [, $user, $report, $link] = $this->bulletin();
        $note = $this->point($report, $user, 'Nota da secretaria');

        $this->get($link->url())
            ->assertOk()
            ->assertSee('id="shared-annotate-toggle"', false)
            ->assertSee('name="guest_name"', false)
            ->assertSee('Nota da secretaria')
            ->assertDontSee($user->name)
            ->assertDontSee('Remover')
            ->assertDontSee('Marcar resolvido');

        $this->post(route('baptism-list.shared.annotate', $link->token), ['report' => $report->id, 'page' => 0, 'x' => 5, 'y' => 5, 'body' => 'Sem nome'])
            ->assertSessionHasErrors('annotation');
        $this->post(route('baptism-list.shared.annotate', $link->token), ['report' => $report->id, 'page' => 0, 'x' => 5, 'y' => 5, 'body' => 'Nome estranho', 'guest_name' => '<b>x</b>'])
            ->assertSessionHasErrors('annotation');

        $this->post(route('baptism-list.shared.annotate', $link->token), [
            'report' => $report->id, 'page' => 0, 'x' => 15, 'y' => 25, 'body' => 'O endereço da Vila Nova está errado', 'guest_name' => 'Maria  Visitante',
        ])->assertRedirect($link->url())->assertSessionHasNoErrors()->assertSessionHas('shared_guest_name', 'Maria  Visitante');

        $guestNote = BaptismListReportAnnotation::query()->where('body', 'O endereço da Vila Nova está errado')->sole();
        $this->assertNull($guestNote->user_id);
        $this->assertSame('Maria Visitante', $guestNote->guest_name);
        $this->assertSame('127.0.0.1', $guestNote->ip_address);
        $this->assertDatabaseHas('activity_log', ['event' => 'annotation_created', 'causer_id' => null]);

        $this->get($link->url())->assertSee('value="Maria  Visitante"', false);
        $this->post(route('baptism-list.shared.annotation.resolve', [$link->token, $note->id]), ['report' => $report->id])
            ->assertRedirect(route('login'));
        $this->post(route('baptism-list.shared.annotation.remove', [$link->token, $guestNote->id]), ['report' => $report->id])
            ->assertRedirect(route('login'));
        $this->assertModelExists($guestNote);

        $this->actingAs($user)->get($link->url())->assertSee('Maria Visitante (visitante)');
    }

    public function test_each_adjustment_alerts_secretaria_in_the_inbox_and_by_email_at_most_every_half_hour(): void
    {
        Mail::fake();
        [$regional, $user, $report, $link] = $this->bulletin();
        $verifier = $this->verifier($regional);
        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $foreignEditor = User::factory()->create(['regional_id' => $other->id]);
        $foreignEditor->givePermissionTo(['editar_evento', 'visualizar_relatorios']);

        $this->actingAs($verifier);
        foreach (['Primeiro ajuste', 'Segundo ajuste'] as $body) {
            $this->post(route('baptism-list.shared.annotate', $link->token), ['report' => $report->id, 'page' => 0, 'x' => 5, 'y' => 5, 'body' => $body])
                ->assertSessionHasNoErrors();
        }

        Mail::assertSent(BaptismListAnnotationAlertMail::class, 1);
        Mail::assertSent(BaptismListAnnotationAlertMail::class, fn (BaptismListAnnotationAlertMail $mail) => $mail->email === $user->email && $mail->annotationBody === 'Primeiro ajuste');
        Mail::assertNotSent(BaptismListAnnotationAlertMail::class, fn (BaptismListAnnotationAlertMail $mail) => in_array($mail->email, [$verifier->email, $foreignEditor->email], true));

        $html = Mail::sent(BaptismListAnnotationAlertMail::class)->first()->render();
        $this->assertStringContainsString('Primeiro ajuste', $html);
        $this->assertStringContainsString('Abrir a lista na Secretaria', $html);

        $inbox = SystemMessageRecipient::query()->where('user_id', $user->id)->with('message')->get();
        $this->assertCount(2, $inbox);
        $this->assertStringContainsString('Segundo ajuste', $inbox->last()->message->body);
        $this->assertSame(0, SystemMessageRecipient::query()->whereIn('user_id', [$verifier->id, $foreignEditor->id])->count());

        $this->travel(31)->minutes();
        $this->post(route('baptism-list.shared.annotate', $link->token), ['report' => $report->id, 'page' => 0, 'x' => 5, 'y' => 5, 'body' => 'Terceiro ajuste']);
        Mail::assertSent(BaptismListAnnotationAlertMail::class, 2);
    }

    public function test_secretaria_sees_open_adjustments_banner_and_pins_on_the_sheet(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $this->point($report, $user, 'Corrigir horário');

        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSee('1 ajuste em aberto apontado no link de revisão')
            ->assertSee('id="ajustes-apontados"', false)
            ->call('setScreen', 'visualizacao')
            ->assertSee('data-notes=', false)
            ->assertSee('Corrigir horário')
            ->assertSee('&quot;number&quot;:1', false);
    }

    public function test_any_logged_in_account_with_the_link_points_adjustments_but_cannot_check_approve_or_resolve(): void
    {
        [$regional, $user, $report, $link] = $this->bulletin();
        $note = $this->point($report, $user, 'Nota da secretaria');

        $noPermission = User::factory()->create(['regional_id' => $regional->id]);
        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $outsider = User::factory()->create(['regional_id' => $other->id]);

        foreach ([$noPermission, $outsider] as $account) {
            $this->actingAs($account)->get($link->url())
                ->assertOk()
                ->assertSee('id="shared-annotate-toggle"', false)
                ->assertSee('Nota da secretaria')
                ->assertDontSee('Marcar como conferido')
                ->assertDontSee('<dialog id="shared-dialog-approve"', false)
                ->assertDontSee('Marcar resolvido');

            $this->post(route('baptism-list.shared.annotate', $link->token), ['report' => $report->id, 'page' => 0, 'x' => 5, 'y' => 5, 'body' => 'Nome errado na linha 3'])
                ->assertRedirect($link->url())
                ->assertSessionHasNoErrors();
            $this->post(route('baptism-list.shared.check', $link->token), ['report' => $report->id])->assertForbidden();
            $this->post(route('baptism-list.shared.annotation.resolve', [$link->token, $note->id]), ['report' => $report->id])->assertForbidden();
        }

        $this->assertSame(2, BaptismListReportAnnotation::query()->where('body', 'Nome errado na linha 3')->count());
        $this->assertDatabaseCount('baptism_list_report_checks', 0);
        $this->assertNull($note->fresh()->resolved_at);
    }

    public function test_only_secretaria_resolves_and_only_the_author_removes(): void
    {
        [$regional, $user, $report, $link] = $this->bulletin();
        $verifier = $this->verifier($regional);
        $mine = $this->point($report, $verifier, 'Meu apontamento');
        $theirs = $this->point($report, $user, 'Apontamento da secretaria');

        $this->actingAs($verifier)
            ->post(route('baptism-list.shared.annotation.resolve', [$link->token, $mine->id]), ['report' => $report->id])
            ->assertForbidden();
        $this->post(route('baptism-list.shared.annotation.remove', [$link->token, $theirs->id]), ['report' => $report->id])
            ->assertForbidden();
        $this->post(route('baptism-list.shared.annotation.remove', [$link->token, $mine->id]), ['report' => $report->id])
            ->assertRedirect($link->url());
        $this->assertModelMissing($mine);

        $this->actingAs($user)
            ->post(route('baptism-list.shared.annotation.resolve', [$link->token, $theirs->id]), ['report' => $report->id, 'resolved' => '1'])
            ->assertRedirect($link->url());
        $this->assertSame($user->id, $theirs->fresh()->resolved_by);
        $this->assertDatabaseHas('activity_log', ['event' => 'annotation_resolved']);

        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSee('Ajustes apontados no link de revisão')
            ->assertSee('Apontamento da secretaria')
            ->call('setAnnotationResolved', $theirs->id, false);
        $this->assertNull($theirs->fresh()->resolved_at);

        Livewire::actingAs($verifier)->test(BaptismListReportPage::class)
            ->assertSee('Apontamento da secretaria')
            ->call('setAnnotationResolved', $theirs->id, true)
            ->assertForbidden();
    }

    public function test_adjustments_can_be_reported_after_approval_but_not_on_a_stale_revision(): void
    {
        [$regional, $user, $report, $link] = $this->bulletin();
        $reader = User::factory()->create(['regional_id' => $regional->id]);
        $this->approve($report, $user);
        $approvedLink = app(BaptismListShareLinks::class)->create($report->fresh(), $user, BaptismListShareLink::KIND_APPROVED, $regional->id);

        $this->actingAs($reader)->get($approvedLink->url())
            ->assertSee('Reportar ajuste')
            ->assertDontSee('Marcar como conferido');
        $this->post(route('baptism-list.shared.annotate', $approvedLink->token), ['report' => $report->id, 'page' => 0, 'x' => 50, 'y' => 60, 'section' => 'batismos', 'body' => 'Depois de publicada: endereço mudou'])
            ->assertSessionHasNoErrors();

        $newer = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user, true);
        $this->post(route('baptism-list.shared.annotate', $link->token), ['report' => $report->id, 'page' => 0, 'x' => 5, 'y' => 5, 'body' => 'Revisão antiga'])
            ->assertSessionHasErrors('annotation');

        $reported = BaptismListReportAnnotation::query()->sole();
        $this->assertSame($report->id, $reported->baptism_list_report_id);
        $this->assertNotSame($newer->id, $reported->baptism_list_report_id);

        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertSet('reportId', $newer->id)
            ->assertSee('Depois de publicada: endereço mudou')
            ->assertSee('R'.sprintf('%02d', $report->revision))
            ->call('setAnnotationResolved', $reported->id, true);
        $this->assertNotNull($reported->fresh()->resolved_at);
    }

    public function test_secretaria_cannot_resolve_an_adjustment_from_another_date_or_regional(): void
    {
        [$regional, $user, $report] = $this->bulletin();
        $other = Regional::query()->create(['name' => 'Outra', 'slug' => 'outra-'.uniqid(), 'is_active' => true]);
        $foreign = BaptismListReport::query()->create([
            'regional_id' => $other->id,
            'issue_date' => '2026-10-15',
            'period_start' => '2026-10-15',
            'period_end' => '2026-11-15',
            'revision' => 0,
            'status' => BaptismListReport::STATUS_DRAFT,
        ]);
        $note = $this->point($foreign, $user, 'De outra regional');

        session(['nexus.active_regional_id' => $regional->id]);
        Livewire::actingAs($user)->test(BaptismListReportPage::class)
            ->assertDontSee('De outra regional')
            ->call('setAnnotationResolved', $note->id, true)
            ->assertForbidden();
        $this->assertNull($note->fresh()->resolved_at);
    }

    private function approve(BaptismListReport $report, User $user): void
    {
        $report->update([
            'status' => BaptismListReport::STATUS_READY,
            'meta' => array_merge($report->meta ?? [], [
                'publication' => ['approved_by' => $user->id, 'approved_at' => now()->toIso8601String()],
            ]),
        ]);
    }

    private function point(BaptismListReport $report, User $author, string $body): BaptismListReportAnnotation
    {
        return $report->annotations()->create([
            'user_id' => $author->id,
            'section_key' => 'batismos',
            'page' => 0,
            'x_pct' => 30,
            'y_pct' => 40,
            'body' => $body,
        ]);
    }

    private function verifier(Regional $regional): User
    {
        $verifier = User::factory()->create(['regional_id' => $regional->id]);
        $verifier->givePermissionTo('visualizar_relatorios');

        return $verifier;
    }

    /**
     * @return array{0: Regional, 1: User, 2: BaptismListReport, 3: BaptismListShareLink}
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
            'title' => 'Batismo A',
            'event_type_id' => EventType::query()->where('slug', 'batismo')->value('id'),
            'starts_at' => Carbon::parse('2026-10-20 18:30:00'),
            'ends_at' => Carbon::parse('2026-10-20 20:30:00'),
            'status' => 'published',
            'include_on_baptism_list' => true,
            'created_by' => $user->id,
        ]);

        $report = app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user);
        $link = app(BaptismListShareLinks::class)->create($report, $user, BaptismListShareLink::KIND_PREVIEW, $regional->id);

        return [$regional, $user, $report->load(['items', 'regional']), $link];
    }
}
