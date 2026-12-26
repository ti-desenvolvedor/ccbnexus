<?php

namespace App\Livewire\Agenda;

use App\Models\Event;
use App\Services\Agenda\AgendaReportColors;
use App\Services\Agenda\EventBulkEdit as BulkEdit;
use App\Services\EventService;
use App\Services\OrganizationalContextService;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

class EventBulkEdit extends Component
{
    use AuthorizesRequests;

    public const KEEP = 'keep';

    #[Url(as: 'modo', except: BulkEdit::MODE_AUDIENCE)]
    public string $mode = BulkEdit::MODE_AUDIENCE;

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

    public string $audienceText = '';

    /** Sim / Não / Manter para cada item de estrutura e de avisos. @var array<string, string> */
    public array $flags = [];

    public string $expectedAttendees = '';

    public bool $clearExpectedAttendees = false;

    public string $otherMaterialsNote = '';

    public string $template = self::KEEP;

    public string $reportColor = self::KEEP;

    public string $groupsMode = self::KEEP;

    /** @var list<int|string> */
    public array $groupIds = [];

    public string $notice = '';

    public function mount(): void
    {
        $this->authorize('updateAny', Event::class);
        if (! in_array($this->mode, BulkEdit::MODES, true)) {
            $this->mode = BulkEdit::MODE_AUDIENCE;
        }
        $this->dateFrom = $this->validDate($this->dateFrom) ?? now()->toDateString();
        $this->dateTo = $this->validDate($this->dateTo) ?? now()->addYear()->endOfYear()->toDateString();
        $this->resetChanges();
    }

    public function setMode(string $mode): void
    {
        if (! in_array($mode, BulkEdit::MODES, true)) {
            return;
        }
        $this->mode = $mode;
        $this->typeFilter = '';
        $this->selected = [];
        $this->notice = '';
        $this->resetErrorBag();
    }

    public function setFlag(string $field, string $value): void
    {
        if (array_key_exists($field, $this->flags) && in_array($value, [self::KEEP, 'yes', 'no'], true)) {
            $this->flags[$field] = $value;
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
        $this->groupIds = [];
        $this->template = self::KEEP;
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

    /** Traz o texto de um evento da lista para o campo, para repetir nos outros. */
    public function copyFrom(int $eventId): void
    {
        $event = Event::query()->findOrFail($eventId);
        $this->authorize('view', $event);
        $this->audienceText = (string) EventService::bulletinAudience($event);
        $this->dispatch('simple-editor-load', target: 'audienceText', html: $this->audienceText);
    }

    public function apply(BulkEdit $bulk, OrganizationalContextService $context): void
    {
        $this->authorize('updateAny', Event::class);
        $this->resetErrorBag();
        $regionalId = $context->activeRegionalId();
        abort_unless($regionalId, 403);

        $count = $this->mode === BulkEdit::MODE_AUDIENCE
            ? $bulk->applyAudience(auth()->user(), (int) $regionalId, $this->selected, $this->audienceText)
            : $bulk->applyFields(auth()->user(), (int) $regionalId, $this->selected, $this->changes());

        $this->selected = [];
        if ($this->mode !== BulkEdit::MODE_AUDIENCE) {
            $this->resetChanges();
        }
        $this->notice = $count === 0
            ? __('Os eventos selecionados já estavam assim. Nada mudou.')
            : trans_choice('{1} 1 evento alterado.|[2,*] :count eventos alterados.', $count, ['count' => $count]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function changes(): array
    {
        $fields = $this->mode === BulkEdit::MODE_STRUCTURE
            ? array_keys(BulkEdit::STRUCTURE_FLAGS + BulkEdit::MEAL_FLAGS)
            : array_keys(BulkEdit::NOTICE_FLAGS);

        $changes = [];
        foreach ($fields as $field) {
            if (($this->flags[$field] ?? self::KEEP) !== self::KEEP) {
                $changes[$field] = $this->flags[$field] === 'yes';
            }
        }

        if ($this->mode === BulkEdit::MODE_STRUCTURE) {
            if ($this->clearExpectedAttendees) {
                $changes['expected_attendees'] = null;
            } elseif (trim($this->expectedAttendees) !== '') {
                $changes['expected_attendees'] = trim($this->expectedAttendees);
            }
            if (trim($this->otherMaterialsNote) !== '') {
                $changes['other_materials_note'] = $this->otherMaterialsNote;
            }

            return $changes;
        }

        if ($this->template !== self::KEEP) {
            $changes['whatsapp_notice_template_id'] = $this->template;
        }
        if ($this->reportColor !== self::KEEP) {
            $changes['report_color'] = $this->reportColor === '' ? null : $this->reportColor;
        }
        if ($this->groupsMode === 'replace') {
            $changes['whatsapp_group_ids'] = $this->groupIds;
        }

        return $changes;
    }

    protected function resetChanges(): void
    {
        $this->flags = array_fill_keys(array_keys(BulkEdit::STRUCTURE_FLAGS + BulkEdit::MEAL_FLAGS + BulkEdit::NOTICE_FLAGS), self::KEEP);
        $this->expectedAttendees = '';
        $this->clearExpectedAttendees = false;
        $this->otherMaterialsNote = '';
        $this->template = self::KEEP;
        $this->reportColor = self::KEEP;
        $this->groupsMode = self::KEEP;
        $this->groupIds = [];
    }

    public function render(BulkEdit $bulk, OrganizationalContextService $context)
    {
        $regionalId = $context->activeRegionalId();
        $from = Carbon::parse($this->validDate($this->dateFrom) ?? now()->toDateString());
        $to = Carbon::parse($this->validDate($this->dateTo) ?? now()->addYear()->endOfYear()->toDateString());
        if ($to->lt($from)) {
            $to = $from->copy();
        }

        $typeId = ctype_digit($this->typeFilter) ? (int) $this->typeFilter : null;
        $results = $regionalId
            ? $bulk->search(auth()->user(), (int) $regionalId, $this->mode, $this->search, $typeId, $from, $to)
            : collect();

        return view('livewire.agenda.event-bulk-edit', [
            'regionalId' => $regionalId,
            'results' => $results,
            'maxResults' => BulkEdit::MAX_RESULTS,
            'eventTypes' => $bulk->eventTypes($this->mode),
            'templates' => $regionalId ? $bulk->templates((int) $regionalId) : collect(),
            'groups' => $regionalId ? $bulk->groups((int) $regionalId) : collect(),
            'colors' => AgendaReportColors::COLORS,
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
