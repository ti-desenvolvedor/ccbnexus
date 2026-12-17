<?php

namespace Tests\Feature;

use App\Livewire\Secretaria\BaptismListReportPage;
use App\Mail\BaptismListApprovalOutcomeMail;
use App\Models\Administration;
use App\Mail\BaptismListApprovalRequestMail;
use App\Models\BaptismListReport;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\SystemMessageRecipient;
use App\Models\User;
use App\Services\BaptismListApprovalRequester;
use App\Services\BaptismListReportBuilder;
use App\Services\BaptismListReportConfirmation;
use Carbon\Carbon;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class BaptismListApprovalRequestTest extends TestCase
{
    use RefreshDatabase;

    private Regional $regional;

    private Regional $neighborRegional;

    private User $secretary;

    private User $approver;

    private User $verifier;

    private User $outsider;

    private BaptismListReport $report;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CcbReferenceDataSeeder::class);

        $this->regional = Regional::query()->create(['name' => 'Regional Embu', 'slug' => 'regional-embu-apr', 'is_active' => true]);
        $this->neighborRegional = Regional::query()->create(['name' => 'Regional Vizinha', 'slug' => 'regional-vizinha-apr', 'is_active' => true]);

        $this->secretary = $this->member($this->regional, 'Ana Secretaria', ['editar_evento', 'visualizar_relatorios']);
        $this->approver = $this->member($this->regional, 'Bruno Aprovador', ['gerenciar_avisos', 'visualizar_relatorios']);
        $this->verifier = $this->member($this->regional, 'Carla Conferente', ['visualizar_relatorios']);
        $this->member($this->regional, 'Davi Sem Perfil', []);
        $this->outsider = $this->member($this->neighborRegional, 'Eva Outra Regional', ['editar_evento', 'visualizar_relatorios']);

        Event::query()->create([
            'regional_id' => $this->regional->id,
            'title' => 'Batismo boletim',
            'event_type_id' => EventType::query()->where('slug', 'batismo')->firstOrFail()->id,
            'starts_at' => Carbon::parse('2026-10-20 18:30:00'),
            'ends_at' => Carbon::parse('2026-10-20 20:30:00'),
            'status' => 'published',
            'include_on_baptism_list' => true,
            'created_by' => $this->secretary->id,
        ]);

        $this->report = app(BaptismListReportBuilder::class)->generateOrSync($this->regional->id, Carbon::parse('2026-10-15'), $this->secretary);
    }

    public function test_recipients_are_only_people_of_the_list_regional_with_profile(): void
    {
        $eligible = app(BaptismListApprovalRequester::class)->eligibleRecipients($this->report, $this->secretary);

        $this->assertSame(['Bruno Aprovador'], $eligible['approvers']->pluck('name')->all());
        $this->assertSame(['Carla Conferente'], $eligible['verifiers']->pluck('name')->all());
    }

    public function test_sending_emails_selected_people_records_history_and_inbox(): void
    {
        $result = app(BaptismListApprovalRequester::class)->send(
            $this->report,
            $this->secretary,
            [$this->approver->id, $this->verifier->id],
            'Podem conferir até quinta?',
            $this->regional->id,
        );

        $this->assertSame(['sent' => 2, 'failed' => 0], $result);
        Mail::assertSent(BaptismListApprovalRequestMail::class, fn ($mail) => $mail->email === $this->approver->email
            && $mail->canApprove
            && $mail->note === 'Podem conferir até quinta?'
            && str_contains($mail->actionUrl, 'lista='.$this->report->id));
        Mail::assertSent(BaptismListApprovalRequestMail::class, fn ($mail) => $mail->email === $this->verifier->email && ! $mail->canApprove);
        Mail::assertNotSent(BaptismListApprovalRequestMail::class, fn ($mail) => $mail->email === $this->outsider->email);

        $history = $this->report->fresh()->meta['approval_requests'];
        $this->assertCount(1, $history);
        $this->assertSame($this->secretary->id, $history[0]['requested_by']);
        $this->assertEqualsCanonicalizing([$this->approver->id, $this->verifier->id], $history[0]['sent_to']);

        $this->assertSame(2, SystemMessageRecipient::query()->where('email_status', SystemMessageRecipient::STATUS_SENT)->count());
        $this->assertDatabaseHas('activity_log', ['event' => 'approval_requested', 'subject_id' => $this->report->id, 'causer_id' => $this->secretary->id]);
    }

    public function test_cannot_send_to_someone_from_another_regional(): void
    {
        $this->expectException(AuthorizationException::class);

        try {
            app(BaptismListApprovalRequester::class)->send($this->report, $this->secretary, [$this->approver->id, $this->outsider->id], null, $this->regional->id);
        } finally {
            Mail::assertNothingSent();
            $this->assertArrayNotHasKey('approval_requests', $this->report->fresh()->meta ?? []);
        }
    }

    public function test_verifier_cannot_request_and_context_must_match(): void
    {
        $requester = app(BaptismListApprovalRequester::class);

        try {
            $requester->send($this->report, $this->verifier, [$this->approver->id], null, $this->regional->id);
            $this->fail('Quem só verifica não pode pedir aprovação.');
        } catch (AuthorizationException) {
        }

        try {
            $requester->send($this->report, $this->secretary, [$this->approver->id], null, $this->neighborRegional->id);
            $this->fail('Contexto ativo de outra regional não pode enviar.');
        } catch (AuthorizationException) {
        }

        Mail::assertNothingSent();
    }

    public function test_repeated_sends_are_throttled(): void
    {
        $requester = app(BaptismListApprovalRequester::class);
        for ($i = 0; $i < BaptismListApprovalRequester::MAX_SENDS; $i++) {
            $requester->send($this->report, $this->secretary, [$this->approver->id], null, $this->regional->id);
        }

        $this->expectException(ValidationException::class);
        $requester->send($this->report, $this->secretary, [$this->approver->id], null, $this->regional->id);
    }

    public function test_requester_is_told_when_the_list_is_approved_or_rejected(): void
    {
        $requester = app(BaptismListApprovalRequester::class);
        $confirmation = app(BaptismListReportConfirmation::class);
        $requester->send($this->report, $this->secretary, [$this->approver->id], null, $this->regional->id);

        $confirmation->reject($this->report, $this->approver, 'Falta o batismo de domingo', $this->regional->id);
        Mail::assertSent(BaptismListApprovalOutcomeMail::class, fn ($mail) => $mail->email === $this->secretary->email
            && ! $mail->approved
            && $mail->reason === 'Falta o batismo de domingo');

        $confirmation->check($this->report, $this->verifier, $this->regional->id);
        $confirmation->approve($this->report->fresh(), $this->approver, $this->regional->id);
        Mail::assertSent(BaptismListApprovalOutcomeMail::class, fn ($mail) => $mail->email === $this->secretary->email && $mail->approved);
        Mail::assertNotSent(BaptismListApprovalOutcomeMail::class, fn ($mail) => $mail->email === $this->approver->email);
    }

    public function test_page_preselects_approvers_and_sends(): void
    {
        session(['nexus.active_regional_id' => $this->regional->id]);

        Livewire::actingAs($this->secretary)
            ->test(BaptismListReportPage::class)
            ->assertSee('Enviar para aprovação')
            ->call('openApprovalRequest')
            ->assertSet('approvalRecipients', [(string) $this->approver->id])
            ->assertSee('Bruno Aprovador')
            ->assertSee('Carla Conferente')
            ->assertDontSee('Eva Outra Regional')
            ->assertDontSee($this->approver->email)
            ->set('approvalNote', 'Conferir até quinta')
            ->call('sendApprovalRequest')
            ->assertDispatched('baptism-request-sent')
            ->assertSee('Último envio por Ana Secretaria')
            ->assertSee('Enviar de novo');

        Mail::assertSent(BaptismListApprovalRequestMail::class, 1);
    }

    public function test_page_rejects_tampered_recipient_and_hides_button_from_verifier(): void
    {
        session(['nexus.active_regional_id' => $this->regional->id]);

        Livewire::actingAs($this->secretary)
            ->test(BaptismListReportPage::class)
            ->call('openApprovalRequest')
            ->set('approvalRecipients', [(string) $this->outsider->id])
            ->call('sendApprovalRequest')
            ->assertForbidden();

        Livewire::actingAs($this->verifier)
            ->test(BaptismListReportPage::class)
            ->assertDontSee('Pedir verificação e aprovação por e-mail')
            ->call('openApprovalRequest')
            ->assertForbidden();

        Mail::assertNothingSent();
    }

    public function test_email_link_opens_the_list_and_switches_to_its_regional(): void
    {
        $neighborAdmin = Administration::query()->create([
            'regional_id' => $this->neighborRegional->id,
            'name' => 'Administração Vizinha',
            'slug' => 'adm-vizinha-apr',
            'is_active' => true,
        ]);
        $this->approver->forceFill(['administration_id' => $neighborAdmin->id])->save();
        session(['nexus.active_regional_id' => $this->neighborRegional->id]);

        Livewire::withQueryParams(['lista' => $this->report->id])
            ->actingAs($this->approver)
            ->test(BaptismListReportPage::class)
            ->assertSet('reportId', $this->report->id);

        $this->assertSame($this->regional->id, (int) session('nexus.active_regional_id'));

        session(['nexus.active_regional_id' => $this->neighborRegional->id]);
        Livewire::withQueryParams(['lista' => $this->report->id])
            ->actingAs($this->outsider)
            ->test(BaptismListReportPage::class)
            ->assertNotSet('reportId', $this->report->id);

        $this->assertSame($this->neighborRegional->id, (int) session('nexus.active_regional_id'));
    }

    public function test_emails_render_summary_note_and_link(): void
    {
        $summary = app(BaptismListApprovalRequester::class)->summary($this->report);
        $url = route('secretaria.baptism-list', ['lista' => $this->report->id]);

        $request = (new BaptismListApprovalRequestMail(
            email: 'bruno@example.com', name: 'Bruno Aprovador', senderName: 'Ana Secretaria', canApprove: true,
            regionalName: 'Regional Embu', summary: $summary, note: "Conferir <b>até</b> quinta", actionUrl: $url,
        ))->render();

        $this->assertStringContainsString('A Paz de Deus, Bruno!', $request);
        $this->assertStringContainsString('Ana Secretaria pediu que você verifique e aprove', $request);
        $this->assertStringContainsString('R'.$summary['revision'], $request);
        $this->assertStringContainsString('Conferir &lt;b&gt;até&lt;/b&gt; quinta', $request);
        $this->assertStringContainsString('Abrir a lista para aprovar', $request);
        $this->assertStringContainsString(e($url), $request);

        $outcome = (new BaptismListApprovalOutcomeMail(
            email: 'ana@example.com', name: 'Ana Secretaria', actorName: 'Bruno Aprovador', approved: false,
            reason: 'Falta o batismo de domingo', regionalName: 'Regional Embu', summary: $summary, actionUrl: $url,
        ))->render();

        $this->assertStringContainsString('Ajuste pedido', $outcome);
        $this->assertStringContainsString('Falta o batismo de domingo', $outcome);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function member(Regional $regional, string $name, array $permissions): User
    {
        $user = User::factory()->create(['regional_id' => $regional->id, 'name' => $name]);
        if ($permissions !== []) {
            $user->givePermissionTo($permissions);
        }

        return $user;
    }
}
