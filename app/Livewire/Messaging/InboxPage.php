<?php

namespace App\Livewire\Messaging;

use App\Livewire\Concerns\UsesAccountPagination;
use App\Models\SystemMessage;
use App\Models\SystemMessageRecipient;
use App\Services\Messaging\AccessGrantAlertPresenter;
use App\Services\Messaging\SystemMessageService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Livewire\WithPagination;

class InboxPage extends Component
{
    use AuthorizesRequests;
    use UsesAccountPagination;
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public string $filter = 'all'; // all | unread

    public string $kind = '';

    public function updatingFilter(): void
    {
        $this->resetPage();
    }

    public function updatingKind(): void
    {
        $this->resetPage();
    }

    public function markRead(int $recipientId, SystemMessageService $messages): void
    {
        $recipient = SystemMessageRecipient::query()
            ->where('user_id', auth()->id())
            ->findOrFail($recipientId);

        $messages->markRead($recipient, auth()->user());
        $this->dispatch('system-messages-updated');
    }

    public function markAllRead(SystemMessageService $messages): void
    {
        $messages->markAllReadFor(auth()->user());
        $this->dispatch('system-messages-updated');
        $this->dispatch('nexus-toast', message: __('Todas as mensagens foram marcadas como lidas.'), tone: 'success');
    }

    public function render()
    {
        $query = SystemMessageRecipient::query()
            ->with(['message.regional'])
            ->where('user_id', auth()->id())
            ->orderByDesc('created_at');

        if ($this->filter === 'unread') {
            $query->whereNull('read_at');
        }

        if (array_key_exists($this->kind, SystemMessage::KINDS)) {
            $query->whereHas('message', fn ($message) => $message->where('kind', $this->kind));
        }

        $items = $query->paginate($this->paginatePerPage());

        return view('livewire.messaging.inbox-page', [
            'items' => $items,
            'grants' => app(AccessGrantAlertPresenter::class)->present($items->getCollection()->pluck('message')->filter(), auth()->user()),
            'kinds' => SystemMessage::KINDS,
            'unreadCount' => SystemMessageRecipient::query()
                ->where('user_id', auth()->id())
                ->whereNull('read_at')
                ->count(),
        ]);
    }
}
