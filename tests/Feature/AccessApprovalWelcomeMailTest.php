<?php

namespace Tests\Feature;

use App\Livewire\Access\AccessRequestList;
use App\Mail\AccessApprovedWelcomeMail;
use App\Models\AccessRequest;
use App\Models\Regional;
use App\Models\User;
use App\Services\AccessRequestService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class AccessApprovalWelcomeMailTest extends TestCase
{
    use RefreshDatabase;

    private Regional $regional;

    private User $approver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->regional = Regional::query()->create(['name' => 'Regional Embu das Artes', 'slug' => 'embu-welcome', 'is_active' => true]);
        $this->approver = User::factory()->create(['regional_id' => $this->regional->id]);
        $this->approver->givePermissionTo('aprovar_acesso');
    }

    public function test_new_account_receives_welcome_with_create_password_link(): void
    {
        Mail::fake();
        $request = $this->pending('Joao da Silva', 'joao@example.com');

        $user = app(AccessRequestService::class)->approve($request, $this->approver, 'ok');

        Mail::assertSent(AccessApprovedWelcomeMail::class, function (AccessApprovedWelcomeMail $mail) use ($user) {
            $this->assertTrue($mail->build()->hasTo('joao@example.com'));
            $this->assertTrue($mail->needsPassword);
            $this->assertSame('Regional Embu das Artes', $mail->regionalName);
            $this->assertStringContainsString('/reset-password/', $mail->actionUrl);

            parse_str((string) parse_url($mail->actionUrl, PHP_URL_QUERY), $query);
            $this->assertSame('joao@example.com', $query['email'] ?? null);
            $token = basename((string) parse_url($mail->actionUrl, PHP_URL_PATH));
            $this->assertTrue(Password::broker()->tokenExists($user, $token));

            return true;
        });
        $this->assertTrue($request->fresh()->meta['welcome_mail']['sent']);
    }

    public function test_existing_account_receives_login_link_without_password_token(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'antigo@example.com', 'regional_id' => $this->regional->id]);
        $request = $this->pending('Antigo Usuario', 'antigo@example.com');

        app(AccessRequestService::class)->approve($request, $this->approver, 'ok');

        Mail::assertSent(AccessApprovedWelcomeMail::class, function (AccessApprovedWelcomeMail $mail) {
            return ! $mail->needsPassword && $mail->actionUrl === route('login');
        });
    }

    public function test_welcome_mail_renders_greeting_and_action(): void
    {
        $mail = new AccessApprovedWelcomeMail(
            email: 'joao@example.com',
            name: 'Joao da Silva',
            actionUrl: 'https://example.test/reset-password/abc?email=joao%40example.com',
            needsPassword: true,
            minutes: 60,
            loginUrl: 'https://example.test/login',
            forgotUrl: 'https://example.test/forgot-password',
            regionalName: 'Regional Embu das Artes',
        );

        $html = $mail->render();

        $this->assertStringContainsString('A Paz de Deus, Joao!', $html);
        $this->assertStringContainsString('Criar minha senha', $html);
        $this->assertStringContainsString('Regional Embu das Artes', $html);
        $this->assertStringContainsString('https://example.test/reset-password/abc', $html);
        $this->assertStringContainsString('60 minutos', $html);
        $this->assertStringContainsString(route('terms'), $html);
        $this->assertStringContainsString('Termo de Acesso, Responsabilidade e Privacidade (LGPD)', $html);

        $text = view($mail->textView, $mail->buildViewData())->render();
        $this->assertStringContainsString(route('terms'), $text);
    }

    public function test_rejection_sends_no_welcome(): void
    {
        Mail::fake();
        $request = $this->pending('Recusado', 'recusado@example.com');

        app(AccessRequestService::class)->reject($request, $this->approver, 'não confirmado');

        Mail::assertNothingSent();
    }

    public function test_approver_from_other_regional_cannot_trigger_welcome(): void
    {
        Mail::fake();
        $other = Regional::query()->create(['name' => 'Regional Outra', 'slug' => 'outra-welcome', 'is_active' => true]);
        $request = $this->pending('Pedido alheio', 'alheio@example.com', $other->id);

        $this->actingAs($this->approver);
        Livewire::test(AccessRequestList::class)
            ->set('review_note', 'tentativa')
            ->call('approve', $request->id)
            ->assertForbidden();

        Mail::assertNothingSent();
        $this->assertSame('pending', $request->fresh()->status);
    }

    public function test_approver_is_told_the_welcome_was_sent(): void
    {
        Mail::fake();
        $request = $this->pending('Maria Souza', 'maria@example.com');

        $this->actingAs($this->approver);
        Livewire::test(AccessRequestList::class)
            ->set('review_note', 'confirmado pelo ancião')
            ->call('approve', $request->id)
            ->assertHasNoErrors()
            ->assertDispatched('nexus-toast', function (string $event, array $params) {
                return $params['tone'] === 'success'
                    && str_contains($params['message'], 'boas-vindas')
                    && str_contains($params['message'], 'maria@example.com');
            });

        Mail::assertSent(AccessApprovedWelcomeMail::class);
    }

    public function test_mail_failure_keeps_approval_and_is_recorded(): void
    {
        Mail::shouldReceive('send')->once()->andThrow(new RuntimeException('smtp fora'));
        $request = $this->pending('Sem Email', 'semenvio@example.com');

        $user = app(AccessRequestService::class)->approve($request, $this->approver, 'ok');

        $fresh = $request->fresh();
        $this->assertSame('approved', $fresh->status);
        $this->assertSame($user->id, $fresh->provisioned_user_id);
        $this->assertFalse($fresh->meta['welcome_mail']['sent']);
        $this->assertDatabaseHas('activity_log', ['event' => 'access_welcome_mail_failed', 'subject_id' => $user->id]);
    }

    public function test_welcome_can_be_resent_after_approval(): void
    {
        Mail::fake();
        $request = $this->pending('Reenvio', 'reenvio@example.com');
        app(AccessRequestService::class)->approve($request, $this->approver, 'ok');
        Mail::assertSent(AccessApprovedWelcomeMail::class, 1);

        $this->actingAs($this->approver);
        Livewire::test(AccessRequestList::class)
            ->call('resendWelcome', $request->id)
            ->assertDispatched('nexus-toast', function (string $event, array $params) {
                return $params['tone'] === 'success'
                    && str_contains($params['message'], 'reenviada')
                    && str_contains($params['message'], 'reenvio@example.com');
            });

        Mail::assertSent(AccessApprovedWelcomeMail::class, 2);
        $this->assertTrue($request->fresh()->meta['welcome_mail']['resend']);
        $this->assertDatabaseHas('activity_log', ['event' => 'access_welcome_mail_resent']);
    }

    public function test_approver_from_other_regional_cannot_resend_welcome(): void
    {
        Mail::fake();
        $other = Regional::query()->create(['name' => 'Regional Outra', 'slug' => 'outra-resend', 'is_active' => true]);
        $request = $this->pending('Pedido alheio', 'alheio-resend@example.com', $other->id);
        $foreignApprover = User::factory()->create(['regional_id' => $other->id]);
        $foreignApprover->givePermissionTo('aprovar_acesso');
        app(AccessRequestService::class)->approve($request, $foreignApprover, 'ok');

        $this->actingAs($this->approver);
        Livewire::test(AccessRequestList::class)
            ->call('resendWelcome', $request->id)
            ->assertForbidden();

        Mail::assertSent(AccessApprovedWelcomeMail::class, 1);
    }

    private function pending(string $name, string $email, ?int $regionalId = null): AccessRequest
    {
        return AccessRequest::query()->create([
            'name' => $name,
            'email' => $email,
            'status' => 'pending',
            'regional_id' => $regionalId ?? $this->regional->id,
        ]);
    }
}
