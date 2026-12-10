<?php

namespace App\Livewire\Messaging;

use App\Livewire\Concerns\UsesAccountPagination;
use App\Models\SystemMessage;
use App\Models\SystemMessageRecipient;
use App\Models\User;
use App\Policies\SystemMessagePolicy;
use App\Services\Messaging\SystemMessageService;
use App\Services\OrganizationalContextService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class OperatorMessagesPage extends Component
{
    use AuthorizesRequests;
    use UsesAccountPagination;
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public string $kind = SystemMessage::KIND_MESSAGE;

    public string $subject = '';

    public string $body = '';

    public string $audience = 'regional'; // regional | me

    public function mount(): void
    {
        $this->authorize('manage', SystemMessage::class);
    }

    public function publish(SystemMessageService $messages, OrganizationalContextService $context): void
    {
        $this->authorize('create', SystemMessage::class);

        $data = $this->validate([
            'kind' => ['required', 'in:message,alert,notice'],
            'subject' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:10000'],
            'audience' => ['required', 'in:regional,me'],
        ]);

        $user = auth()->user();
        $regionalId = $context->activeRegionalId();

        if (! $user->isSuperAdmin() && ! $regionalId) {
            throw ValidationException::withMessages([
                'audience' => __('Seleccione um contexto regional activo antes de enviar.'),
            ]);
        }

        if (! $user->isSuperAdmin() && $regionalId && ! in_array((int) $regionalId, $user->accessibleRegionalIds(), true)) {
            abort(403);
        }

        $recipientIds = $this->audience === 'me'
            ? [$user->id]
            : User::query()
                ->when($regionalId, fn ($q) => $q->where('regional_id', $regionalId))
                ->when(! $regionalId && $user->isSuperAdmin(), fn ($q) => $q->whereNotNull('id'))
                ->pluck('id')
                ->all();

        if ($recipientIds === []) {
            throw ValidationException::withMessages([
                'audience' => __('Não há destinatários neste âmbito.'),
            ]);
        }

        $messages->publish([
            'kind' => $data['kind'],
            'subject' => $data['subject'],
            'body' => $data['body'],
            'regional_id' => $regionalId,
            'created_by' => $user->id,
            'email_status' => SystemMessageRecipient::STATUS_SKIPPED,
            'whatsapp_status' => SystemMessageRecipient::STATUS_SKIPPED,
        ], $recipientIds);

        $this->reset(['subject', 'body']);
        $this->kind = SystemMessage::KIND_MESSAGE;
        $this->audience = 'regional';
        $this->resetPage();
        $this->dispatch('nexus-toast', message: __('Mensagem publicada na central.'), tone: 'success');
        $this->dispatch('system-messages-updated');
    }

    public function render(OrganizationalContextService $context)
    {
        $user = auth()->user();
        $regionalId = $context->activeRegionalId();

        $query = SystemMessage::query()
            ->withCount('recipients')
            ->with(['author'])
            ->orderByDesc('created_at');

        if (! $user->isSuperAdmin()) {
            $query->where('regional_id', $regionalId ?: 0);
        } elseif ($regionalId) {
            $query->where('regional_id', $regionalId);
        }

        return view('livewire.messaging.operator-messages-page', [
            'messages' => $query->paginate($this->paginatePerPage()),
            'canAnalyze' => $user->can('analyze', SystemMessage::class),
            'permission' => SystemMessagePolicy::PERMISSION_MANAGE,
        ]);
    }
}
