<?php

namespace App\Livewire\Agenda;

use App\Models\Event;
use App\Models\EventType;
use App\Services\Agenda\EventBulkDeletion;
use App\Services\OrganizationalContextService;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

class EventBulkDelete extends Component
{
    use AuthorizesRequests;

    #[Url(except: 'busca')]
    public string $tab = 'busca';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'tipo', except: '')]
    public string $typeFilter = '';

    #[Url(as: 'de')]
    public string $dateFrom = '';

    #[Url(as: 'ate')]
    public string $dateTo = '';

    /** @var list<int> */
    public array $selected = [];

    public string $reason = '';

    public string $notice = '';

    public function mount(): void
    {
        $this->authorize('deleteAny', Event::class);
        $this->dateFrom = $this->validDate($this->dateFrom) ?? now()->startOfYear()->toDateString();
        $this->dateTo = $this->validDate($this->dateTo) ?? now()->addYear()->endOfYear()->toDateString();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['busca', 'duplicados'], true)) {
            $this->tab = $tab;
            $this->selected = [];
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'typeFilter', 'dateFrom', 'dateTo'], true)) {
            $this->selected = [];
        }
    }

    #[On('nexus-context-updated')]
    public function refreshForContext(): void
    {
        $this->selected = [];
    }

    /**
     * @param  list<int>  $ids
     */
    public function selectIds(array $ids): void
    {
        $this->selected = array_values(array_unique(array_map('intval', [...$this->selected, ...$ids])));
    }

    public function clearSelection(): void
    {
        $this->selected = [];
    }

    public function deleteSelected(EventBulkDeletion $deletion, OrganizationalContextService $context): void
    {
        $this->authorize('deleteAny', Event::class);
        $this->resetErrorBag();
        $regionalId = $context->activeRegionalId();
        abort_unless($regionalId, 403);

        $count = $deletion->delete(auth()->user(), (int) $regionalId, $this->selected, $this->reason);

        $this->selected = [];
        $this->reason = '';
        $this->notice = trans_choice('{1} 1 evento excluído.|[2,*] :count eventos excluídos.', $count, ['count' => $count]);
        $this->dispatch('bulk-delete-done');
    }

    public function render(EventBulkDeletion $deletion, OrganizationalContextService $context)
    {
        $regionalId = $context->activeRegionalId();
        $from = Carbon::parse($this->validDate($this->dateFrom) ?? now()->startOfYear()->toDateString());
        $to = Carbon::parse($this->validDate($this->dateTo) ?? now()->addYear()->endOfYear()->toDateString());
        if ($to->lt($from)) {
            $to = $from->copy();
        }

        $results = collect();
        $groups = [];
        if ($regionalId) {
            if ($this->tab === 'duplicados') {
                $groups = $deletion->duplicates((int) $regionalId, $from, $to);
            } else {
                $typeId = ctype_digit($this->typeFilter) ? (int) $this->typeFilter : null;
                $results = $deletion->search((int) $regionalId, $this->search, $typeId, $from, $to);
            }
        }

        $suggested = collect($groups)->flatMap(fn (array $group) => collect($group['extras'])->pluck('id'))->values()->all();

        return view('livewire.agenda.event-bulk-delete', [
            'regionalId' => $regionalId,
            'results' => $results,
            'groups' => $groups,
            'suggested' => $suggested,
            'deletion' => $deletion,
            'maxResults' => EventBulkDeletion::MAX_RESULTS,
            'maxPerBatch' => EventBulkDeletion::MAX_PER_BATCH,
            'eventTypes' => EventType::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    protected function validDate(string $value): ?string
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
