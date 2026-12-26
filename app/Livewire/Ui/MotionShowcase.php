<?php

namespace App\Livewire\Ui;

use Livewire\Component;

class MotionShowcase extends Component
{
    public const DEMO_CODE = '2468';

    public bool $notifications = true;

    public bool $favorite = false;

    public ?string $lastConfirmation = null;

    public function save(): bool
    {
        usleep(app()->runningUnitTests() ? 0 : 700_000);

        return true;
    }

    public function confirmHold(): void
    {
        $this->lastConfirmation = 'segurando';
    }

    public function confirmSlide(): void
    {
        $this->lastConfirmation = 'arrastando';
    }

    public function verifyCode(string $code): bool
    {
        return hash_equals(self::DEMO_CODE, $code);
    }

    public function toggleFavorite(bool $on): bool
    {
        $this->favorite = $on;

        return true;
    }

    public function render()
    {
        return view('livewire.ui.motion-showcase');
    }
}
