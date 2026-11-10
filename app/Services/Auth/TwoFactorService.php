<?php

namespace App\Services\Auth;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use RuntimeException;

class TwoFactorService
{
    public function __construct(private Google2FA $google2fa)
    {
    }

    public function isRequiredFor(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $permissions = (array) config('nexus.two_factor.required_permissions', []);
        if ($permissions === []) {
            return false;
        }

        if ($user->hasAnyPermission($permissions)) {
            return true;
        }

        return $user->scopedRoleAssignments()
            ->whereHas('role.permissions', fn ($q) => $q->whereIn('name', $permissions))
            ->exists();
    }

    public function mustEnroll(User $user): bool
    {
        return (bool) config('nexus.two_factor.enforce', true)
            && ! $user->hasTwoFactorEnabled()
            && $this->isRequiredFor($user);
    }

    /**
     * Gera um segredo novo ainda não confirmado (substitui um pendente).
     */
    public function beginEnrollment(User $user): void
    {
        if ($user->hasTwoFactorEnabled()) {
            throw new RuntimeException('A verificação em duas etapas já está ativa.');
        }

        $user->forceFill([
            'two_factor_secret' => $this->google2fa->generateSecretKey(32),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    public function otpauthUrl(User $user): string
    {
        return $this->google2fa->getQRCodeUrl(
            (string) config('nexus.two_factor.issuer', 'CCB Nexus'),
            $user->email,
            (string) $user->two_factor_secret,
        );
    }

    public function qrCodeSvg(User $user): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(192, 1), new SvgImageBackEnd));

        return $writer->writeString($this->otpauthUrl($user));
    }

    /**
     * @return list<string> códigos de recuperação (mostrados uma única vez)
     */
    public function confirm(User $user, string $code): array
    {
        if ($user->hasTwoFactorEnabled() || blank($user->two_factor_secret)) {
            throw new RuntimeException('Não há ativação pendente.');
        }

        if (! $this->verifyTotp($user, $code)) {
            return [];
        }

        $codes = $this->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $codes,
        ])->save();

        activity('security')
            ->performedOn($user)
            ->causedBy($user)
            ->event('two_factor_enabled')
            ->log('Verificação em duas etapas ativada');

        return $codes;
    }

    /**
     * Valida código TOTP ou código de recuperação (consumido ao usar).
     */
    public function verify(User $user, string $code): bool
    {
        if (! $user->hasTwoFactorEnabled()) {
            return false;
        }

        if ($this->verifyTotp($user, $code)) {
            return true;
        }

        return $this->consumeRecoveryCode($user, $code);
    }

    /**
     * @return list<string>
     */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = $this->generateRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        activity('security')
            ->performedOn($user)
            ->causedBy($user)
            ->event('two_factor_recovery_regenerated')
            ->log('Códigos de recuperação gerados de novo');

        return $codes;
    }

    /**
     * @param  bool  $administrative  reset pelo suporte (CLI): ignora a obrigatoriedade
     */
    public function disable(User $user, ?string $justification = null, bool $administrative = false): void
    {
        if (! $administrative && $this->isRequiredFor($user) && config('nexus.two_factor.enforce', true)) {
            throw new RuntimeException('A sua conta exige verificação em duas etapas.');
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $log = activity('security')
            ->performedOn($user)
            ->event('two_factor_disabled')
            ->withProperties(array_filter([
                'justification' => $justification,
                'via' => $administrative ? 'cli' : 'profile',
            ]));

        if (! $administrative) {
            $log->causedBy($user);
        }

        $log->log('Verificação em duas etapas desativada');
    }

    private function verifyTotp(User $user, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $secret = (string) $user->two_factor_secret;
        if ($secret === '' || ! $this->google2fa->verifyKey($secret, $code, 1)) {
            return false;
        }

        // Um código TOTP vale ~90s com a janela; não aceitar o mesmo duas vezes.
        return Cache::add('2fa-used|'.$user->getKey().'|'.$code, true, now()->addSeconds(120));
    }

    private function consumeRecoveryCode(User $user, string $code): bool
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return false;
        }

        /** @var Collection<int, string> $codes */
        $codes = collect((array) $user->two_factor_recovery_codes);
        $match = $codes->first(fn (string $stored) => hash_equals($stored, $code));
        if ($match === null) {
            return false;
        }

        $user->forceFill([
            'two_factor_recovery_codes' => $codes->reject(fn (string $stored) => $stored === $match)->values()->all(),
        ])->save();

        activity('security')
            ->performedOn($user)
            ->causedBy($user)
            ->event('two_factor_recovery_used')
            ->withProperties(['remaining' => $codes->count() - 1])
            ->log('Código de recuperação usado no login');

        return true;
    }

    /**
     * @return list<string>
     */
    private function generateRecoveryCodes(): array
    {
        $count = max(4, (int) config('nexus.two_factor.recovery_codes', 8));

        return collect(range(1, $count))
            ->map(fn () => Str::upper(Str::random(5).'-'.Str::random(5)))
            ->all();
    }
}
