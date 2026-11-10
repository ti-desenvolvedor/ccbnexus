<?php

use App\Providers\RouteServiceProvider;
use App\Services\Auth\TwoFactorChallenge;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $code = '';

    public bool $recovery = false;

    public function mount(TwoFactorChallenge $challenge): void
    {
        if ($challenge->pendingUser() === null) {
            $challenge->cancel();
            $this->redirectRoute('login', navigate: true);
        }
    }

    public function toggleRecovery(): void
    {
        $this->recovery = ! $this->recovery;
        $this->reset('code');
        $this->resetErrorBag();
    }

    public function verify(TwoFactorChallenge $challenge): void
    {
        $this->validate(['code' => ['required', 'string', 'max:32']]);

        try {
            $challenge->complete($this->code);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->reset('code');

            if ($challenge->pendingUser() === null) {
                session()->flash('status', $e->validator->errors()->first('code'));
                $this->redirectRoute('login', navigate: true);

                return;
            }

            throw $e;
        }

        $this->redirectIntended(default: RouteServiceProvider::HOME, navigate: true);
    }
}; ?>

<div>
    <h1 class="text-lg font-semibold text-gray-900">Verificação em duas etapas</h1>
    <p class="mb-4 mt-1 text-sm text-gray-700">
        @if ($recovery)
            Digite um dos códigos de recuperação que guardou ao ativar. Cada código só funciona uma vez.
        @else
            Abra o aplicativo autenticador no celular e digite o código de 6 dígitos da conta CCB Nexus.
        @endif
    </p>

    <form wire:submit="verify">
        <div>
            <x-input-label for="code" :value="$recovery ? 'Código de recuperação' : 'Código do aplicativo'" />
            <x-text-input
                wire:model="code"
                id="code"
                class="mt-1 block w-full"
                type="text"
                name="code"
                required
                autofocus
                autocomplete="one-time-code"
                :inputmode="$recovery ? 'text' : 'numeric'"
            />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>

        <div class="mt-4 flex flex-col-reverse items-stretch gap-2 sm:flex-row sm:items-center sm:justify-between">
            <button type="button" wire:click="toggleRecovery" class="inline-flex min-h-11 items-center text-sm font-semibold text-gray-800 underline decoration-gray-400 underline-offset-4 focus:outline-none focus-visible:rounded-md focus-visible:ring-2 focus-visible:ring-primary-500">
                {{ $recovery ? 'Usar o aplicativo' : 'Perdi o celular: usar código de recuperação' }}
            </button>
            <x-primary-button wire:loading.attr="disabled" wire:target="verify">
                <span wire:loading.remove wire:target="verify">Entrar</span>
                <span wire:loading wire:target="verify">Verificando…</span>
            </x-primary-button>
        </div>
    </form>
</div>
