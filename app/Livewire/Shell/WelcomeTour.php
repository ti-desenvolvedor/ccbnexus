<?php

namespace App\Livewire\Shell;

use App\Models\Regional;
use App\Services\Auth\ImpersonationService;
use App\Services\Auth\TwoFactorService;
use App\Services\OrganizationalContextService;
use App\Support\NexusTutorials;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class WelcomeTour extends Component
{
    public bool $autoStart = false;

    public function mount(TwoFactorService $twoFactor): void
    {
        $user = Auth::user();
        $this->autoStart = $user !== null
            && $user->needsOnboarding()
            && ! $this->impersonating()
            && ! $twoFactor->mustEnroll($user);
    }

    #[On('nexus-tour-finished')]
    public function finish(string $outcome = 'completed', string $tour = NexusTutorials::PANEL): void
    {
        $this->autoStart = false;
        $user = Auth::user();
        if (! $user || $this->impersonating()) {
            return;
        }

        if ($tour === NexusTutorials::PANEL) {
            $user->markOnboardingSeen($outcome);
        }

        if ($outcome === 'completed') {
            $user->markTutorialSeen($tour);
        }
    }

    public function render(OrganizationalContextService $context)
    {
        $user = Auth::user();
        $regionalId = $context->activeRegionalId();

        return view('livewire.shell.welcome-tour', [
            'firstName' => $user ? (string) str($user->name)->before(' ') : '',
            'regionalName' => $regionalId ? Regional::query()->whereKey($regionalId)->value('name') : null,
            'tutorials' => NexusTutorials::forUser($user),
        ]);
    }

    private function impersonating(): bool
    {
        return session()->has(ImpersonationService::SESSION_KEY);
    }
}
