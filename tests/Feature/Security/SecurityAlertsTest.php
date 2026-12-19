<?php

namespace Tests\Feature\Security;

use App\Mail\SecurityAlertMail;
use App\Models\SystemMessage;
use App\Models\User;
use App\Services\Auth\ImpersonationService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecurityAlertsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config(['nexus.security.alerts.emails' => 'seguranca@example.com']);
    }

    public function test_super_admin_grant_sends_alert(): void
    {
        $user = User::factory()->create();
        Mail::assertNothingSent();

        $user->forceFill(['is_super_admin' => true])->save();

        Mail::assertSent(SecurityAlertMail::class, fn (SecurityAlertMail $mail) => $mail->type === 'super_admin_granted'
            && $mail->hasTo('seguranca@example.com')
            && $mail->context['user_id'] === $user->id);
    }

    public function test_high_role_alerts_but_regular_role_does_not(): void
    {
        Role::findOrCreate('Administrador', 'web');
        Role::findOrCreate('Visualizador', 'web');
        $user = User::factory()->create();

        $user->assignRole('Visualizador');
        Mail::assertNotSent(SecurityAlertMail::class);

        $user->assignRole('Administrador');
        Mail::assertSent(SecurityAlertMail::class, fn (SecurityAlertMail $mail) => $mail->type === 'high_role_granted');
    }

    public function test_alert_names_who_received_and_who_granted_the_access(): void
    {
        Role::findOrCreate('Administrador', 'web');
        $admin = User::factory()->create(['name' => 'Ana Admin', 'email' => 'ana@example.com']);
        $admin->forceFill(['is_super_admin' => true])->save();
        $target = User::factory()->create(['name' => 'Bruno Alvo', 'email' => 'bruno@example.com']);
        $this->actingAs($admin);

        $target->assignRole('Administrador');
        $target->forceFill(['is_super_admin' => true])->save();

        foreach (['high_role_granted', 'super_admin_granted'] as $type) {
            Mail::assertSent(SecurityAlertMail::class, fn (SecurityAlertMail $mail) => $mail->type === $type
                && str_contains($mail->summary, 'Usuário que recebeu: Bruno Alvo <bruno@example.com>')
                && str_contains($mail->summary, 'Concedido por: Ana Admin <ana@example.com>')
                && $mail->context['by_user_email'] === 'ana@example.com');
        }

        $messages = SystemMessage::query()->where('kind', SystemMessage::KIND_ALERT)->get();
        $high = $messages->firstWhere('meta.type', 'high_role_granted');
        $this->assertSame('Alerta de segurança: Papel Administrador atribuído a Bruno Alvo', $high->subject);
        $this->assertSame('Administrador', $high->meta['context']['roles']);
        $this->assertStringContainsString('Usuário que recebeu: Bruno Alvo <bruno@example.com>', $high->body);
        $super = $messages->where('meta.type', 'super_admin_granted')->firstWhere('meta.context.user_id', $target->id);
        $this->assertSame('Alerta de segurança: Super-administrador concedido a Bruno Alvo', $super->subject);
        $this->assertStringContainsString('Concedido por: Ana Admin', $high->body);
        $this->assertStringNotContainsString('high_role_granted', $high->subject);
    }

    public function test_alert_without_session_says_it_came_from_the_system(): void
    {
        $user = User::factory()->create(['name' => 'Carla Seed']);
        $user->forceFill(['is_super_admin' => true])->save();

        Mail::assertSent(SecurityAlertMail::class, fn (SecurityAlertMail $mail) => str_contains($mail->summary, 'Usuário que recebeu: Carla Seed')
            && str_contains($mail->summary, 'Concedido por: sistema'));
    }

    public function test_impersonation_start_sends_alert(): void
    {
        $actor = User::factory()->create();
        $actor->forceFill(['is_super_admin' => true])->save();
        $target = User::factory()->create();
        $this->actingAs($actor);

        app(ImpersonationService::class)->start($actor, $target, 'Suporte ao pedido de ajuda por telefone');

        Mail::assertSent(SecurityAlertMail::class, fn (SecurityAlertMail $mail) => $mail->type === 'impersonation_started'
            && str_contains((string) $mail->context['justification'], 'Suporte'));
    }

    public function test_lockout_alert_is_deduplicated_per_ip(): void
    {
        $request = Request::create('/login', 'POST', server: ['REMOTE_ADDR' => '198.51.100.7']);

        event(new Lockout($request));
        event(new Lockout($request));

        Mail::assertSent(SecurityAlertMail::class, 1);
    }

    public function test_without_recipients_only_logs(): void
    {
        config(['nexus.security.alerts.emails' => '']);

        User::factory()->create()->forceFill(['is_super_admin' => true])->save();

        Mail::assertNothingSent();
    }

    public function test_user_mass_assignment_ignores_verification_and_privilege_fields(): void
    {
        $user = new User([
            'name' => 'X',
            'email' => 'x@example.com',
            'email_verified_at' => now(),
            'google_id' => 'abc',
            'is_super_admin' => true,
            'two_factor_secret' => 'SECRET',
            'two_factor_confirmed_at' => now(),
        ]);

        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->google_id);
        $this->assertNull($user->is_super_admin);
        $this->assertNull($user->two_factor_confirmed_at);
        $this->assertNull($user->getAttributes()['two_factor_secret'] ?? null);
    }

    public function test_activity_log_retention_is_scheduled(): void
    {
        $this->assertSame(730, config('activitylog.delete_records_older_than_days'));

        $this->app->forgetInstance(Schedule::class);
        $commands = collect(app(Schedule::class)->events())->map(fn ($event) => (string) $event->command);

        $this->assertTrue($commands->contains(fn (string $command) => str_contains($command, 'activitylog:clean') && str_contains($command, '--force')));
    }
}
