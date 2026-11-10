<?php

use App\Services\Auth\TwoFactorService;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $code = '';

    public string $current_password = '';

    public string $enableError = '';

    /** @var list<string> */
    public array $recoveryCodes = [];

    public function enable(TwoFactorService $twoFactor): void
    {
        try {
            $user = Auth::user();
            $twoFactor->beginEnrollment($user);
            $user->refresh();
            $this->reset('code', 'recoveryCodes', 'enableError');
        } catch (\Throwable $e) {
            report($e);
            $this->enableError = __('Não foi possível iniciar a verificação. Tente novamente ou contacte o suporte.');
        }
    }

    public function confirm(TwoFactorService $twoFactor): void
    {
        $this->validate(['code' => ['required', 'string', 'max:10']]);

        $codes = $twoFactor->confirm(Auth::user(), $this->code);
        $this->reset('code');

        if ($codes === []) {
            $this->addError('code', __('Código inválido. Confira a hora do celular e tente o código seguinte.'));

            return;
        }

        $this->recoveryCodes = $codes;
    }

    public function cancelEnrollment(): void
    {
        $user = Auth::user();
        if (! $user->hasTwoFactorEnabled()) {
            $user->forceFill(['two_factor_secret' => null])->save();
        }
        $this->reset('code');
    }

    public function regenerateCodes(TwoFactorService $twoFactor): void
    {
        $this->validate(['current_password' => ['required', 'string', 'current_password']]);
        $this->recoveryCodes = $twoFactor->regenerateRecoveryCodes(Auth::user());
        $this->reset('current_password');
    }

    public function disable(TwoFactorService $twoFactor): void
    {
        $this->validate(['current_password' => ['required', 'string', 'current_password']]);

        try {
            $twoFactor->disable(Auth::user());
        } catch (\RuntimeException $e) {
            $this->addError('current_password', $e->getMessage());

            return;
        }

        $this->reset('current_password', 'recoveryCodes');
    }

    public function with(TwoFactorService $twoFactor): array
    {
        $user = Auth::user();
        $pending = ! $user->hasTwoFactorEnabled() && filled($user->two_factor_secret);
        $qrSvg = null;

        if ($pending) {
            try {
                $qrSvg = $twoFactor->qrCodeSvg($user);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return [
            'enabled' => $user->hasTwoFactorEnabled(),
            'pending' => $pending,
            'required' => $twoFactor->isRequiredFor($user),
            'qrSvg' => $qrSvg,
            'secret' => $pending ? (string) $user->two_factor_secret : null,
            'remaining' => count((array) $user->two_factor_recovery_codes),
        ];
    }
}; ?>

<section id="two-factor">
    <x-profile.section
        :title="__('Verificação em duas etapas')"
        :description="__('Além da senha, o login pede um código de 6 dígitos do aplicativo autenticador (Google Authenticator, Microsoft Authenticator, Authy).')"
    >
        <x-slot name="icon">
            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
            </svg>
        </x-slot>

        <div class="space-y-4">
            @if ($required && ! $enabled)
                <x-nexus.alert tone="warning">
                    {{ __('As suas permissões exigem verificação em duas etapas. Ative para continuar a usar o sistema.') }}
                </x-nexus.alert>
            @endif

            @if ($enableError !== '')
                <x-nexus.alert tone="danger">{{ $enableError }}</x-nexus.alert>
            @endif

            @if ($enabled)
                <x-nexus.alert tone="success">
                    {{ __('Ativa. Restam :count códigos de recuperação.', ['count' => $remaining]) }}
                </x-nexus.alert>
            @endif

            @php
                $flashRecoveryCodes = session('two_factor_recovery_codes');
                $shownRecoveryCodes = $recoveryCodes !== [] ? $recoveryCodes : (is_array($flashRecoveryCodes) ? $flashRecoveryCodes : []);
            @endphp

            @if ($shownRecoveryCodes !== [])
                <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                    <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Códigos de recuperação') }}</p>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('Guarde num lugar seguro. Cada um entra uma vez se perder o celular. Não voltam a aparecer.') }}</p>
                    <ul class="mt-3 grid grid-cols-2 gap-2 font-mono text-sm text-slate-900 dark:text-slate-100">
                        @foreach ($shownRecoveryCodes as $recoveryCode)
                            <li>{{ $recoveryCode }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($pending)
                <div class="space-y-4">
                    <p class="text-sm text-slate-700 dark:text-slate-200">{{ __('1. Leia o QR code com o aplicativo autenticador.') }}</p>
                    @if ($qrSvg)
                        <div class="inline-block rounded-xl bg-white p-3">{!! $qrSvg !!}</div>
                    @else
                        <x-nexus.alert tone="warning">
                            {{ __('Não foi possível gerar o QR code. Use a chave abaixo no aplicativo autenticador.') }}
                        </x-nexus.alert>
                    @endif
                    <p class="text-sm text-slate-600 dark:text-slate-300">
                        {{ __('Sem câmera? Digite a chave:') }}
                        <span class="break-all font-mono text-slate-900 dark:text-slate-100">{{ $secret }}</span>
                    </p>
                    <form method="POST" action="{{ route('profile.two-factor.confirm') }}" class="space-y-3">
                        @csrf
                        <div>
                            <x-input-label for="two_factor_code" :value="__('2. Digite o código de 6 dígitos')" />
                            <x-text-input name="code" id="two_factor_code" class="mt-1 block w-full" type="text" inputmode="numeric" autocomplete="one-time-code" value="{{ old('code') }}" />
                            <x-input-error :messages="$errors->get('code')" class="mt-2" />
                        </div>
                        <div class="flex items-center gap-4">
                            <x-primary-button type="submit">{{ __('Confirmar e ativar') }}</x-primary-button>
                            <button form="two-factor-cancel" type="submit" class="inline-flex min-h-11 items-center text-sm font-semibold text-slate-700 underline underline-offset-4 dark:text-slate-200">
                                {{ __('Cancelar') }}
                            </button>
                        </div>
                    </form>
                    <form id="two-factor-cancel" method="POST" action="{{ route('profile.two-factor.cancel') }}" class="hidden">
                        @csrf
                    </form>
                </div>
            @elseif (! $enabled)
                <form method="POST" action="{{ route('profile.two-factor.begin') }}">
                    @csrf
                    <x-primary-button type="submit">{{ __('Ativar verificação em duas etapas') }}</x-primary-button>
                </form>
            @else
                <div class="space-y-3 border-t border-slate-200 pt-4 dark:border-slate-800">
                    <div>
                        <x-input-label for="two_factor_password" :value="__('Senha atual (para gerar códigos novos ou desativar)')" />
                        <x-text-input wire:model="current_password" id="two_factor_password" type="password" class="mt-1 block w-full" autocomplete="current-password" />
                        <x-input-error :messages="$errors->get('current_password')" class="mt-2" />
                    </div>
                    <div class="flex flex-wrap items-center gap-4">
                        <x-secondary-button type="button" wire:click="regenerateCodes">{{ __('Gerar códigos novos') }}</x-secondary-button>
                        @unless ($required)
                            <x-danger-button type="button" wire:click="disable">{{ __('Desativar') }}</x-danger-button>
                        @endunless
                    </div>
                </div>
            @endif
        </div>
    </x-profile.section>
</section>
