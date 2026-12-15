<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Services\Auth\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_two_factor_requires_code_before_authenticating(): void
    {
        $user = $this->userWithTwoFactor();

        Volt::test('pages.auth.login')
            ->set('form.email', $user->email)
            ->set('form.password', 'password')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();

        Volt::test('pages.auth.two-factor-challenge')
            ->set('code', $this->otp($user))
            ->call('verify')
            ->assertHasNoErrors()
            ->assertRedirect(RouteServiceProvider::HOME);

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_without_two_factor_is_unchanged(): void
    {
        $user = User::factory()->create();

        Volt::test('pages.auth.login')
            ->set('form.email', $user->email)
            ->set('form.password', 'password')
            ->call('login')
            ->assertRedirect(RouteServiceProvider::HOME);

        $this->assertAuthenticatedAs($user);
    }

    public function test_challenge_without_pending_login_redirects_to_login(): void
    {
        Volt::test('pages.auth.two-factor-challenge')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_wrong_codes_cancel_pending_login(): void
    {
        config(['nexus.two_factor.max_challenge_attempts' => 3]);
        $user = $this->userWithTwoFactor();
        $this->startLogin($user);

        $challenge = Volt::test('pages.auth.two-factor-challenge');
        $challenge->set('code', '000000')->call('verify')->assertHasErrors(['code']);
        $challenge->set('code', '111111')->call('verify')->assertHasErrors(['code']);
        $challenge->set('code', '222222')->call('verify')->assertRedirect(route('login'));

        Volt::test('pages.auth.two-factor-challenge')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_totp_code_cannot_be_replayed(): void
    {
        $user = $this->userWithTwoFactor();
        $code = $this->otp($user);
        $service = app(TwoFactorService::class);

        $this->assertTrue($service->verify($user, $code));
        $this->assertFalse($service->verify($user, $code));
    }

    public function test_recovery_code_works_once(): void
    {
        $user = $this->userWithTwoFactor();
        $recovery = $user->two_factor_recovery_codes[0];
        $service = app(TwoFactorService::class);

        $this->assertTrue($service->verify($user, strtolower($recovery)));
        $this->assertFalse($service->verify($user->fresh(), $recovery));
        $this->assertCount(7, $user->fresh()->two_factor_recovery_codes);
    }

    public function test_enrollment_confirms_and_returns_recovery_codes(): void
    {
        $user = User::factory()->create();
        $service = app(TwoFactorService::class);

        $service->beginEnrollment($user);
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
        $this->assertSame([], $service->confirm($user->fresh(), '123456'));

        $codes = $service->confirm($user->fresh(), $this->otp($user->fresh()));
        $this->assertCount(8, $codes);
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
        $this->assertNotSame($user->fresh()->getRawOriginal('two_factor_secret'), $user->fresh()->two_factor_secret);
    }

    public function test_profile_form_enrolls_and_shows_recovery_codes_once(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $form = Volt::test('profile.two-factor-authentication-form')
            ->call('enable')
            ->assertSee('<svg', false);

        $form->set('code', '000000')->call('confirm')->assertHasErrors(['code']);

        $form->set('code', $this->otp($user->fresh()))
            ->call('confirm')
            ->assertHasNoErrors()
            ->assertSee($user->fresh()->two_factor_recovery_codes[0]);

        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());

        Volt::test('profile.two-factor-authentication-form')
            ->assertDontSee($user->fresh()->two_factor_recovery_codes[0]);
    }

    public function test_profile_http_enrollment_shows_qr_and_confirms(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('profile.two-factor.begin'))
            ->assertRedirect(route('profile').'#two-factor');

        $this->assertNotEmpty($user->fresh()->two_factor_secret);
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());

        $this->get(route('profile'))
            ->assertOk()
            ->assertSee('<svg', false);

        $this->post(route('profile.two-factor.confirm'), ['code' => '000000'])
            ->assertRedirect(route('profile').'#two-factor')
            ->assertSessionHasErrors('code');

        $this->post(route('profile.two-factor.confirm'), ['code' => $this->otp($user->fresh())])
            ->assertRedirect(route('profile').'#two-factor')
            ->assertSessionHas('two_factor_recovery_codes');

        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_sensitive_accounts_are_forced_to_enroll(): void
    {
        config(['nexus.two_factor.enforce' => true]);
        Permission::findOrCreate('aprovar_acesso', 'web');

        $approver = User::factory()->create();
        $approver->givePermissionTo('aprovar_acesso');
        $this->actingAs($approver)->get(route('dashboard'))->assertRedirect(route('profile').'#two-factor');
        $this->actingAs($approver)->get(route('profile'))->assertOk();
        $this->actingAs($approver)->get(route('terms'))->assertOk();

        $admin = User::factory()->create();
        $admin->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('profile').'#two-factor');

        $enrolled = $this->userWithTwoFactor();
        $enrolled->givePermissionTo('aprovar_acesso');
        $this->actingAs($enrolled)->get(route('dashboard'))->assertOk();
    }

    public function test_account_pending_enrollment_can_still_use_livewire_on_the_profile(): void
    {
        config(['nexus.two_factor.enforce' => true]);
        Permission::findOrCreate('aprovar_acesso', 'web');
        $approver = User::factory()->create();
        $approver->givePermissionTo('aprovar_acesso');

        $response = $this->actingAs($approver)
            ->withHeaders(['X-Livewire' => 'true'])
            ->postJson('/livewire/update', ['components' => []]);

        $this->assertNotContains($response->status(), [302, 403], 'O update do Livewire não pode ser barrado pelo 2FA pendente.');
        $this->actingAs($approver)->getJson(route('dashboard'))->assertForbidden();
    }

    public function test_regular_accounts_are_not_forced_to_enroll(): void
    {
        config(['nexus.two_factor.enforce' => true]);

        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk();
    }

    public function test_required_account_cannot_disable_but_support_can_reset(): void
    {
        config(['nexus.two_factor.enforce' => true]);
        Permission::findOrCreate('aprovar_acesso', 'web');
        $user = $this->userWithTwoFactor();
        $user->givePermissionTo('aprovar_acesso');

        try {
            app(TwoFactorService::class)->disable($user);
            $this->fail('Conta obrigada a 2FA não deve conseguir desativar.');
        } catch (\RuntimeException) {
            $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
        }

        $this->artisan('nexus:2fa-reset', ['email' => $user->email])->assertFailed();
        $this->artisan('nexus:2fa-reset', ['email' => $user->email, '--reason' => 'Celular perdido, confirmado por telefone'])
            ->assertSuccessful();

        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
        $this->assertDatabaseHas('activity_log', ['event' => 'two_factor_disabled', 'subject_id' => $user->id]);
    }

    public function test_password_change_logs_out_other_sessions(): void
    {
        $user = User::factory()->create();
        $staleHash = $user->getAuthPassword();

        $user->forceFill(['password' => Hash::make('Outra-Senha-123!')])->save();

        $this->actingAs($user)
            ->withSession(['password_hash_web' => $staleHash])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    private function userWithTwoFactor(): User
    {
        $user = User::factory()->create();
        $service = app(TwoFactorService::class);
        $service->beginEnrollment($user);
        $service->confirm($user->fresh(), $this->otp($user->fresh()));
        Cache::flush();

        return $user->fresh();
    }

    private function startLogin(User $user): void
    {
        Volt::test('pages.auth.login')
            ->set('form.email', $user->email)
            ->set('form.password', 'password')
            ->call('login')
            ->assertRedirect(route('two-factor.challenge'));
    }

    private function otp(User $user): string
    {
        return app(Google2FA::class)->getCurrentOtp((string) $user->two_factor_secret);
    }
}
