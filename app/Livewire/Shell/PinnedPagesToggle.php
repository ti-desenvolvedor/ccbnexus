<?php

namespace App\Livewire\Shell;

use App\Models\User;
use App\Services\Shell\PinnedPageService;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Livewire\Attributes\On;
use Livewire\Component;

class PinnedPagesToggle extends Component
{
    #[On('nexus-toggle-pinned-page')]
    public function togglePinnedPage(?string $route = null, ?string $label = null, ?string $url = null): void
    {
        $user = Auth::user();
        if (! $user) {
            $this->notifyPinned(null, __('Inicie sessão para fixar páginas.'), 'warning');

            return;
        }

        try {
            $result = app(PinnedPageService::class)->toggle(
                $user,
                (string) ($route ?? ''),
                (string) ($label ?? ''),
                $url
            );
        } catch (InvalidArgumentException) {
            $this->notifyPinned($user->fresh(), __('Não foi possível fixar esta página.'), 'warning');

            return;
        }

        $message = $result['pinned']
            ? __('Página fixada nos favoritos.')
            : __('Página removida dos favoritos.');

        $this->notifyPinned($user->fresh(), $message, 'success', $result['pinned']);
    }

    private function notifyPinned(?User $user, string $message, string $kind, ?bool $pinned = null): void
    {
        $payload = [
            'pinned' => $pinned,
            'pages' => $user?->pinnedPages() ?? [],
            'message' => $message,
            'kind' => $kind,
        ];
        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->js(<<<JS
            window.dispatchEvent(new CustomEvent('nexus-pinned-updated', { detail: {$payloadJson} }));
        JS);
    }

    public function render()
    {
        return view('livewire.shell.pinned-pages-toggle');
    }
}
