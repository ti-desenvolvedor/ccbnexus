<?php

namespace App\Livewire\Agenda;

use App\Models\ImportBatch;
use App\Models\ImportRow;
use App\Services\Imports\EventImportDefinition;
use App\Services\Imports\ImportBatchService;
use App\Services\OrganizationalContextService;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class EventImportWizard extends Component
{
    use WithFileUploads;
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    #[Locked]
    public ?int $batchId = null;

    public $upload = null;

    public string $filter = 'all';

    public string $search = '';

    public ?int $expandedRowId = null;

    public ?int $editingRowId = null;

    /** @var array<string, string> */
    public array $edit = [];

    public bool $confirming = false;

    public string $justification = '';

    public bool $cancelling = false;

    public function mount(?ImportBatch $batch = null): void
    {
        if ($batch?->exists) {
            $this->authorize('view', $batch);
            $this->batchId = $batch->id;
            $this->filter = $batch->status === ImportBatch::STATUS_COMPLETED ? 'applied' : 'all';

            return;
        }

        $this->authorize('create', ImportBatch::class);
    }

    public function updatingFilter(): void
    {
        $this->resetPage();
        $this->expandedRowId = null;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function startImport(ImportBatchService $service, OrganizationalContextService $context): void
    {
        $this->authorize('create', ImportBatch::class);
        $maxKb = (int) config('nexus.imports.max_file_kb', 5120);

        $this->validate([
            'upload' => ['required', 'file', 'max:'.$maxKb, 'mimes:xlsx,csv,txt'],
        ], [
            'upload.required' => 'Escolha a planilha.',
            'upload.max' => 'A planilha passa de '.intdiv($maxKb, 1024).' MB.',
            'upload.mimes' => 'Envie um arquivo .xlsx ou .csv.',
        ]);

        $batch = $service->createFromUpload(
            auth()->user(),
            $this->upload,
            $context->activeRegionalId(),
            $context->activeAdministrationId(),
        );

        $this->redirectRoute('agenda.imports.show', ['batch' => $batch->uuid], navigate: true);
    }

    public function tick(ImportBatchService $service): void
    {
        $batch = $this->batch();
        if (! $batch || ! $batch->isProcessing()) {
            return;
        }
        $this->authorize('view', $batch);

        if ($service->shouldDriveFromUi($batch)) {
            $service->advance($batch, 1.2);
        }
    }

    public function resolve(int $rowId, string $resolution, ImportBatchService $service): void
    {
        $batch = $this->batchOrFail();
        $service->resolve($batch, $this->row($batch, $rowId), $resolution, auth()->user());
    }

    public function bulk(string $resolution, ImportBatchService $service, ?string $conflictType = null): void
    {
        $batch = $this->batchOrFail();
        $changed = $service->bulkResolve($batch, $resolution, auth()->user(), $conflictType);
        $this->dispatch('nexus-toast',
            message: $changed > 0
                ? "{$changed} conflito(s) marcados como «".ImportRow::resolutionLabel($resolution).'».'
                : 'Nenhum conflito aceita essa opção.',
            tone: $changed > 0 ? 'success' : 'warning',
        );
    }

    public function toggleCompare(int $rowId): void
    {
        $this->expandedRowId = $this->expandedRowId === $rowId ? null : $rowId;
    }

    public function openEdit(int $rowId): void
    {
        $batch = $this->batchOrFail();
        $this->authorize('review', $batch);
        $row = $this->row($batch, $rowId);
        $raw = $row->raw ?? [];
        $data = $row->data ?? [];

        $this->editingRowId = $row->id;
        $this->edit = [
            'tipo_evento' => (string) (EventImportDefinition::value($raw, 'tipo_evento') ?? ''),
            'titulo' => (string) (EventImportDefinition::value($raw, 'titulo') ?? ''),
            'data' => ! empty($data['starts_at']) ? substr($data['starts_at'], 0, 10) : (string) (EventImportDefinition::value($raw, 'data') ?? ''),
            'inicio' => ! empty($data['starts_at']) ? substr($data['starts_at'], 11, 5) : (string) (EventImportDefinition::value($raw, 'inicio') ?? ''),
            'fim' => ! empty($data['ends_at']) ? substr($data['ends_at'], 11, 5) : (string) (EventImportDefinition::value($raw, 'fim') ?? ''),
            'casa_ou_local' => (string) (EventImportDefinition::value($raw, 'casa_ou_local') ?? ''),
            'sala' => (string) (EventImportDefinition::value($raw, 'sala') ?? ''),
            'status' => (string) (EventImportDefinition::value($raw, 'status') ?? 'rascunho'),
            'observacoes' => (string) (EventImportDefinition::value($raw, 'observacoes') ?? ''),
        ];
        $this->resetErrorBag();
    }

    public function saveEdit(ImportBatchService $service): void
    {
        $batch = $this->batchOrFail();
        $this->validate([
            'edit.tipo_evento' => ['required', 'string', 'max:120'],
            'edit.titulo' => ['nullable', 'string', 'max:255'],
            'edit.data' => ['required', 'string', 'max:20'],
            'edit.inicio' => ['required', 'string', 'max:8'],
            'edit.fim' => ['nullable', 'string', 'max:8'],
            'edit.casa_ou_local' => ['nullable', 'string', 'max:255'],
            'edit.sala' => ['nullable', 'string', 'max:255'],
            'edit.status' => ['nullable', 'string', 'max:40'],
            'edit.observacoes' => ['nullable', 'string', 'max:5000'],
        ], [], [
            'edit.tipo_evento' => 'tipo de evento',
            'edit.data' => 'data',
            'edit.inicio' => 'início',
        ]);

        $row = $service->updateRow($batch, $this->row($batch, (int) $this->editingRowId), $this->edit, auth()->user());
        $this->editingRowId = null;
        $this->edit = [];

        $this->dispatch('nexus-toast',
            message: match ($row->status) {
                ImportRow::STATUS_VALID => "Linha {$row->row_number} corrigida e pronta para importar.",
                ImportRow::STATUS_CONFLICT => "Linha {$row->row_number} salva: ainda há conflito para decidir.",
                default => "Linha {$row->row_number} salva, mas ainda tem erro.",
            },
            tone: $row->status === ImportRow::STATUS_VALID ? 'success' : 'warning',
        );
    }

    public function cancelEdit(): void
    {
        $this->editingRowId = null;
        $this->edit = [];
        $this->resetErrorBag();
    }

    public function openConfirm(): void
    {
        $this->authorize('review', $this->batchOrFail());
        $this->justification = '';
        $this->resetErrorBag();
        $this->confirming = true;
    }

    public function confirmImport(ImportBatchService $service): void
    {
        $batch = $this->batchOrFail();
        $service->confirm($batch, auth()->user(), $this->justification);
        $this->confirming = false;
        $this->filter = 'applied';
        $this->resetPage();
    }

    public function cancelBatch(ImportBatchService $service): void
    {
        $service->cancel($this->batchOrFail(), auth()->user());
        $this->cancelling = false;
    }

    public function render(EventImportDefinition $definition)
    {
        $batch = $this->batch();

        return view('livewire.agenda.event-import-wizard', [
            'batch' => $batch,
            'step' => $this->stepFor($batch),
            'steps' => $batch?->steps()->orderBy('id')->get() ?? collect(),
            'rows' => $batch && in_array($batch->status, [ImportBatch::STATUS_REVIEW, ImportBatch::STATUS_APPLYING, ImportBatch::STATUS_COMPLETED], true)
                ? $this->rowsQuery($batch)->paginate(25)
                : null,
            'counts' => $batch ? $this->counts($batch) : [],
            'summary' => $batch?->status === ImportBatch::STATUS_REVIEW ? $this->summary($batch) : null,
            'canReview' => $batch ? auth()->user()->can('review', $batch) : false,
            'canCancel' => $batch ? auth()->user()->can('cancel', $batch) : false,
            'editOptions' => $batch && $this->editingRowId ? $this->editOptions($definition, $batch) : null,
            'maxMb' => intdiv((int) config('nexus.imports.max_file_kb', 5120), 1024),
            'maxRows' => (int) config('nexus.imports.max_rows', 2000),
            'activeRegionalId' => app(OrganizationalContextService::class)->activeRegionalId(),
        ]);
    }

    private function stepFor(?ImportBatch $batch): int
    {
        return match ($batch?->status) {
            null => 1,
            ImportBatch::STATUS_UPLOADED, ImportBatch::STATUS_PARSING => 2,
            ImportBatch::STATUS_REVIEW => 3,
            default => 4,
        };
    }

    private function rowsQuery(ImportBatch $batch)
    {
        $query = $batch->rows()->orderBy('row_number');

        match ($this->filter) {
            'valid' => $query->where('status', ImportRow::STATUS_VALID),
            'conflict' => $query->where('status', ImportRow::STATUS_CONFLICT),
            'pending' => $query->where('status', ImportRow::STATUS_CONFLICT)->whereNull('resolution'),
            'invalid' => $query->where('status', ImportRow::STATUS_INVALID),
            'applied' => $query->whereIn('applied_action', ['created', 'updated']),
            'created', 'updated', 'skipped', 'failed' => $query->where('applied_action', $this->filter),
            default => null,
        };

        if (($term = trim($this->search)) !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%';
            $query->where(fn ($q) => $q->where('raw', 'like', $like)->orWhere('display', 'like', $like));
        }

        return $query;
    }

    /**
     * @return array<string, int>
     */
    private function counts(ImportBatch $batch): array
    {
        $status = $batch->rows()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $applied = $batch->rows()->whereNotNull('applied_action')->selectRaw('applied_action, count(*) as total')->groupBy('applied_action')->pluck('total', 'applied_action');

        return [
            'all' => (int) $status->sum(),
            'valid' => (int) ($status[ImportRow::STATUS_VALID] ?? 0),
            'conflict' => (int) ($status[ImportRow::STATUS_CONFLICT] ?? 0),
            'invalid' => (int) ($status[ImportRow::STATUS_INVALID] ?? 0),
            'pending' => $batch->rows()->where('status', ImportRow::STATUS_CONFLICT)->whereNull('resolution')->count(),
            'created' => (int) ($applied['created'] ?? 0),
            'updated' => (int) ($applied['updated'] ?? 0),
            'skipped' => (int) ($applied['skipped'] ?? 0),
            'failed' => (int) ($applied['failed'] ?? 0),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function summary(ImportBatch $batch): array
    {
        $byResolution = $batch->rows()
            ->where('status', '!=', ImportRow::STATUS_INVALID)
            ->selectRaw('resolution, count(*) as total')
            ->groupBy('resolution')
            ->pluck('total', 'resolution');

        return [
            'create' => (int) ($byResolution[ImportRow::RESOLUTION_CREATE] ?? 0),
            'replace' => (int) ($byResolution[ImportRow::RESOLUTION_REPLACE] ?? 0),
            'skip' => (int) (($byResolution[ImportRow::RESOLUTION_SKIP] ?? 0) + ($byResolution[ImportRow::RESOLUTION_KEEP] ?? 0)) + (int) $batch->invalid_rows,
            'pending' => (int) ($byResolution[''] ?? 0) + $batch->rows()->where('status', ImportRow::STATUS_CONFLICT)->whereNull('resolution')->count(),
        ];
    }

    /**
     * @return array<string, list<array{value: string, label: string}>>
     */
    private function editOptions(EventImportDefinition $definition, ImportBatch $batch): array
    {
        $catalog = $definition->catalog($batch);
        $unique = fn (array $map, string $value, string $label): array => collect($map)
            ->unique(fn ($m) => $m->id)
            ->map(fn ($m) => ['value' => (string) $m->{$value}, 'label' => (string) $m->{$label}])
            ->sortBy('label')
            ->values()
            ->all();

        $places = collect($unique($catalog['houses'], 'name', 'name'))
            ->merge($unique($catalog['locations'], 'name', 'name'))
            ->unique('value')
            ->values();

        return [
            'types' => $unique($catalog['types'], 'slug', 'name'),
            'places' => $places->all(),
            'rooms' => $catalog['rooms']->map(fn ($r) => ['value' => $r->name, 'label' => $r->name])->unique('value')->sortBy('label')->values()->all(),
            'statuses' => [
                ['value' => 'rascunho', 'label' => 'Rascunho'],
                ['value' => 'pendente', 'label' => 'Pendente'],
                ['value' => 'publicado', 'label' => 'Publicado'],
            ],
        ];
    }

    private function batch(): ?ImportBatch
    {
        return $this->batchId
            ? ImportBatch::query()->with(['user:id,name', 'confirmer:id,name', 'regional:id,name', 'administration:id,name'])->find($this->batchId)
            : null;
    }

    private function batchOrFail(): ImportBatch
    {
        $batch = $this->batch();
        abort_unless($batch, 404);
        $this->authorize('view', $batch);

        return $batch;
    }

    private function row(ImportBatch $batch, int $rowId): ImportRow
    {
        return $batch->rows()->with('conflictEvent')->whereKey($rowId)->firstOrFail();
    }
}
