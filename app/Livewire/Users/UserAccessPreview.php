<?php

namespace App\Livewire\Users;

use App\Models\User;
use App\Services\UserAccessPreviewService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class UserAccessPreview extends Component
{
    use AuthorizesRequests;

    public User $user;

    public function mount(User $user): void
    {
        $this->authorize('view', $user);
        $this->user = $user;
    }

    public function render(UserAccessPreviewService $preview)
    {
        $this->authorize('view', $this->user);

        $viewer = auth()->user();
        abort_unless($viewer instanceof User, 403);

        return view('livewire.users.user-access-preview', [
            'preview' => $preview->preview($viewer, $this->user),
        ]);
    }
}
