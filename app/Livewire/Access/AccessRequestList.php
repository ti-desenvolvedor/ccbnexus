<?php

namespace App\Livewire\Access;

use App\Livewire\Concerns\UsesAccountPagination;
use App\Models\AccessRequest;
use App\Services\AccessRequestService;
use App\Services\OrganizationalContextService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\WithPagination;

class AccessRequestList extends Component
{
    use AuthorizesRequests;
    use UsesAccountPagination;
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public string $review_note = '';

    public function approve(int $id, AccessRequestService $access): void
    {
        $req = AccessRequest::query()->findOrFail($id);
        $this->authorize('update', $req);

        $note = trim($this->review_note);
        if ($note === '') {
            $this->addError('review_note', __('Justificativa obrigatória para aprovar.'));

            return;
        }

        try {
            $access->approve($req, auth()->user(), $note);
        } catch (InvalidArgumentException $e) {
            $this->addError('review_note', $e->getMessage());

            return;
        }

        $this->review_note = '';
        $welcomeSent = (bool) ($req->fresh()->meta['welcome_mail']['sent'] ?? false);
        $this->dispatch('nexus-toast',
            message: $welcomeSent
                ? __('Pedido aprovado. :name recebeu a mensagem de boas-vindas em :email.', ['name' => $req->name, 'email' => $req->email])
                : __('Pedido aprovado, mas a mensagem de boas-vindas não foi enviada. Envie o link de senha pela tela de usuários.'),
            tone: $welcomeSent ? 'success' : 'warning',
        );
    }

    public function reject(int $id, AccessRequestService $access): void
    {
        $req = AccessRequest::query()->findOrFail($id);
        $this->authorize('update', $req);

        try {
            $access->reject($req, auth()->user(), trim($this->review_note) ?: null);
        } catch (InvalidArgumentException $e) {
            $this->addError('review_note', $e->getMessage());

            return;
        }

        $this->review_note = '';
        $this->dispatch('nexus-toast', message: __('Pedido rejeitado.'), tone: 'success');
    }

    public function resendWelcome(int $id, AccessRequestService $access): void
    {
        $req = AccessRequest::query()->findOrFail($id);
        $this->authorize('update', $req);

        try {
            $sent = $access->resendWelcome($req, auth()->user());
        } catch (InvalidArgumentException $e) {
            $this->dispatch('nexus-toast', message: $e->getMessage(), tone: 'warning');

            return;
        }

        $this->dispatch('nexus-toast',
            message: $sent
                ? __('Mensagem de boas-vindas reenviada para :email.', ['email' => $req->email])
                : __('Não foi possível reenviar a mensagem para :email.', ['email' => $req->email]),
            tone: $sent ? 'success' : 'warning',
        );
    }

    public function render(OrganizationalContextService $context)
    {
        $this->authorize('viewAny', AccessRequest::class);

        $user = auth()->user();
        $query = AccessRequest::query()
            ->with(['regional', 'administration', 'publicDepartment'])
            ->orderByDesc('created_at');

        if (! $user->isSuperAdmin()) {
            $ids = $user->accessibleRegionalIds();
            $active = $context->activeRegionalId();
            $allowed = $ids;
            if ($active && in_array($active, $ids, true)) {
                $allowed[] = $active;
            }
            $query->whereIn('regional_id', $allowed === [] ? [-1] : array_values(array_unique($allowed)));
        }

        return view('livewire.access.access-request-list', [
            'requests' => $query->paginate($this->paginatePerPage()),
        ]);
    }
}
