<?php

namespace App\Livewire\Messaging;

use App\Livewire\Concerns\UsesAccountPagination;
use App\Models\SystemMessage;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Livewire\WithPagination;

class AdminMessagesPage extends Component
{
    use AuthorizesRequests;
    use UsesAccountPagination;
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public string $kind = '';

    public string $search = '';

    public function mount(): void
    {
        $this->authorize('analyze', SystemMessage::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingKind(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = SystemMessage::query()
            ->with(['regional', 'author'])
            ->withCount([
                'recipients',
                'recipients as unread_recipients_count' => fn ($q) => $q->whereNull('read_at'),
                'recipients as email_failed_count' => fn ($q) => $q->where('email_status', 'failed'),
            ])
            ->orderByDesc('created_at');

        if (in_array($this->kind, [SystemMessage::KIND_MESSAGE, SystemMessage::KIND_ALERT, SystemMessage::KIND_NOTICE], true)) {
            $query->where('kind', $this->kind);
        }

        if ($this->search !== '') {
            $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $this->search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('subject', 'like', $term)->orWhere('body', 'like', $term);
            });
        }

        return view('livewire.messaging.admin-messages-page', [
            'messages' => $query->paginate($this->paginatePerPage()),
        ]);
    }
}
