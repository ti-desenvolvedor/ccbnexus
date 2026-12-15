<?php

namespace App\Services\Imports;

use App\Models\Administration;
use App\Models\Event;
use App\Models\EventRoleTemplate;
use App\Models\EventType;
use App\Models\ImportBatch;
use App\Models\ImportRow;
use App\Models\Location;
use App\Models\MeetingRoom;
use App\Models\MinistryServant;
use App\Models\PrayerHouse;
use App\Models\PublicPosition;
use App\Models\User;
use App\Models\WhatsAppNoticeTemplate;
use App\Services\EventService;
use App\Services\RoomReservationService;
use App\Services\ScopedAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class EventImportDefinition implements ImportDefinition
{
    public const REQUIRED_HEADERS = ['tipo_evento', 'data', 'inicio'];

    /** Coluna canónica => aliases aceitos (o primeiro é o canónico). */
    public const ALIASES = [
        'tipo_evento' => ['tipo_evento', 'tipo', 'tipo_de_evento'],
        'titulo' => ['titulo', 'nome', 'evento'],
        'data' => ['data', 'dia'],
        'inicio' => ['inicio', 'hora_inicio', 'horario', 'hora'],
        'fim' => ['fim', 'hora_fim', 'termino', 'hora_termino'],
        'casa_ou_local' => ['casa_ou_local', 'casa', 'local', 'casa_de_oracao', 'igreja'],
        'administracao' => ['administracao', 'adm'],
        'sala' => ['sala', 'sala_de_reuniao'],
        'status' => ['status', 'situacao'],
        'atende' => ['atende', 'quem_atende', 'atendimento'],
        'publico_cargos' => ['publico_cargos', 'publico', 'cargos'],
        'boletim' => ['boletim', 'lista_de_batismos'],
        'whatsapp' => ['whatsapp', 'wa'],
        'observacoes' => ['observacoes', 'descricao', 'obs'],
        'chave_externa' => ['chave_externa', 'chave', 'codigo'],
    ];

    public const LABELS = [
        'tipo_evento' => 'Tipo de evento',
        'titulo' => 'Título',
        'data' => 'Data',
        'inicio' => 'Início',
        'fim' => 'Fim',
        'casa_ou_local' => 'Casa ou local',
        'administracao' => 'Administração',
        'sala' => 'Sala',
        'status' => 'Situação',
        'atende' => 'Atende',
        'publico_cargos' => 'Público (cargos)',
        'boletim' => 'Boletim',
        'whatsapp' => 'WhatsApp',
        'observacoes' => 'Observações',
        'chave_externa' => 'Chave externa',
    ];

    private const STATUS_LABELS = [
        'draft' => 'Rascunho',
        'pending_approval' => 'Pendente',
        'published' => 'Publicado',
    ];

    /** @var array<string, array<string, mixed>> */
    private array $catalogs = [];

    public function __construct(
        protected EventService $events,
        protected ScopedAccessService $scopedAccess,
        protected RoomReservationService $reservations,
    ) {}

    public function type(): string
    {
        return ImportBatch::TYPE_EVENTS;
    }

    public function sheetName(): string
    {
        return 'Eventos';
    }

    /**
     * @param  list<string>  $headers
     * @return list<string>
     */
    public static function canonicalHeaders(array $headers): array
    {
        $out = [];
        foreach ($headers as $header) {
            foreach (self::ALIASES as $canonical => $aliases) {
                if (in_array($header, $aliases, true)) {
                    $out[] = $canonical;
                }
            }
        }

        return array_values(array_unique($out));
    }

    public static function value(array $raw, string $canonical): mixed
    {
        foreach (self::ALIASES[$canonical] ?? [$canonical] as $alias) {
            if (array_key_exists($alias, $raw) && $raw[$alias] !== null && $raw[$alias] !== '') {
                return $raw[$alias];
            }
        }

        return null;
    }

    public static function matchKey(?string $value): string
    {
        $value = Str::lower(Str::ascii(trim((string) $value)));

        return trim(preg_replace('/[^a-z0-9]+/', ' ', $value) ?? '');
    }

    public function evaluate(ImportBatch $batch, array $rows, User $user): void
    {
        $catalog = $this->catalog($batch);

        foreach ($rows as $row) {
            $this->normalizeRow($batch, $row, $user, $catalog);
        }

        $valid = array_values(array_filter($rows, fn (ImportRow $r) => $r->status === ImportRow::STATUS_VALID));
        if ($valid !== []) {
            $this->detectConflicts($batch, $valid, $user, $catalog);
        }

        foreach ($rows as $row) {
            $row->resolution = match ($row->status) {
                ImportRow::STATUS_VALID => ImportRow::RESOLUTION_CREATE,
                ImportRow::STATUS_INVALID => ImportRow::RESOLUTION_SKIP,
                default => null,
            };
        }
    }

    public function apply(ImportBatch $batch, ImportRow $row, User $user): array
    {
        $data = $row->data ?? [];

        if ($row->resolution === ImportRow::RESOLUTION_REPLACE) {
            $event = $row->conflictEvent;
            if (! $event || ($row->display['conflict_locked'] ?? false) || ! Gate::forUser($user)->allows('update', $event)) {
                throw ValidationException::withMessages(['row' => 'Sem permissão para substituir o evento existente.']);
            }

            $before = $this->snapshot($event);
            $payload = $this->payload($data, forUpdate: true);
            $payload['meta'] = array_merge($event->meta ?? [], array_filter([
                'import_batch_id' => $batch->id,
                'import_row' => $row->row_number,
                'import_key' => $data['import_key'] ?? null,
            ], fn ($v) => $v !== null));

            $event = $this->events->update($event, $payload, $user);

            return ['action' => 'updated', 'event_id' => $event->id, 'before' => $before, 'after' => $this->snapshot($event->fresh())];
        }

        if (! Gate::forUser($user)->allows('create', Event::class)
            || ! $this->scopedAccess->canInScope($user, 'criar_evento', (int) $data['regional_id'], $data['administration_id'] ?? null, (int) $data['event_type_id'])) {
            throw ValidationException::withMessages(['row' => 'Sem permissão para criar este evento neste âmbito.']);
        }

        $payload = $this->payload($data, forUpdate: false);
        $payload['meta'] = array_filter([
            'import_batch_id' => $batch->id,
            'import_row' => $row->row_number,
            'import_key' => $data['import_key'] ?? null,
        ], fn ($v) => $v !== null);

        $event = $this->events->store($payload, $user);
        $this->assignAttendant($event, $data);

        return ['action' => 'created', 'event_id' => $event->id, 'before' => null, 'after' => $this->snapshot($event->fresh())];
    }

    /**
     * Resumo legível do evento (antes/depois e comparação lado a lado).
     *
     * @return array<string, string>
     */
    public function snapshot(Event $event): array
    {
        $event->loadMissing(['eventType:id,name', 'location:id,name', 'meetingRoom:id,name', 'administration:id,name']);

        return [
            'Título' => (string) $event->title,
            'Tipo' => (string) ($event->eventType?->name ?? '—'),
            'Data' => $event->starts_at?->format('d/m/Y') ?? '—',
            'Horário' => ($event->starts_at?->format('H:i') ?? '—').' – '.($event->ends_at?->format('H:i') ?? '—'),
            'Local' => (string) ($event->location?->name ?? '—'),
            'Administração' => (string) ($event->administration?->name ?? 'Regional'),
            'Sala' => (string) ($event->meetingRoom?->name ?? '—'),
            'Situação' => $event->statusLabel(),
            'Boletim' => $event->include_on_baptism_list ? 'Sim' : 'Não',
            'WhatsApp' => $event->whatsapp_enabled ? 'Sim' : 'Não',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function catalog(ImportBatch $batch): array
    {
        $key = $batch->regional_id.':'.($batch->administration_id ?? 0);
        if (isset($this->catalogs[$key])) {
            return $this->catalogs[$key];
        }

        $rid = (int) $batch->regional_id;
        $administrations = Administration::query()->where('regional_id', $rid)->where('is_active', true)->get(['id', 'name', 'slug', 'regional_id']);
        $adminIds = $administrations->pluck('id')->all();
        $houses = PrayerHouse::query()->where('is_active', true)->whereIn('administration_id', $adminIds ?: [0])->get(['id', 'name', 'location_id', 'administration_id']);
        $locations = Location::query()
            ->where(fn ($q) => $q->where('regional_id', $rid)->orWhereIn('administration_id', $adminIds ?: [0]))
            ->get(['id', 'name', 'administration_id', 'regional_id']);
        $rooms = MeetingRoom::query()
            ->where('is_active', true)
            ->where(function ($q) use ($adminIds, $houses) {
                $q->where(fn ($a) => $a->where('owner_type', (new Administration)->getMorphClass())->whereIn('owner_id', $adminIds ?: [0]))
                    ->orWhere(fn ($h) => $h->where('owner_type', (new PrayerHouse)->getMorphClass())->whereIn('owner_id', $houses->pluck('id')->all() ?: [0]));
            })
            ->get(['id', 'name', 'owner_type', 'owner_id', 'location_id']);

        $index = function (Collection $items, array $fields): array {
            $map = [];
            foreach ($items as $item) {
                foreach ($fields as $field) {
                    $k = self::matchKey((string) ($item->{$field} ?? ''));
                    if ($k !== '' && ! isset($map[$k])) {
                        $map[$k] = $item;
                    }
                }
            }

            return $map;
        };

        return $this->catalogs[$key] = [
            'types' => $index(EventType::query()->where('is_active', true)->orderBy('sort_order')->get(), ['slug', 'name']),
            'administrations' => $index($administrations, ['name', 'slug']),
            'administrationsById' => $administrations->keyBy('id'),
            'houses' => $index($houses, ['name']),
            'locations' => $index($locations, ['name']),
            'locationsById' => $locations->keyBy('id'),
            'rooms' => $rooms,
            'positions' => $index(PublicPosition::query()->active()->forRegionalContext($rid)->get(['id', 'name', 'slug']), ['slug', 'name']),
            'waTemplateId' => WhatsAppNoticeTemplate::query()
                ->where('is_active', true)
                ->where('is_default', true)
                ->where(fn ($q) => $q->where('regional_id', $rid)->orWhereNull('regional_id'))
                ->orderByRaw('case when regional_id is null then 1 else 0 end')
                ->value('id'),
        ];
    }

    /**
     * @param  array<string, mixed>  $catalog
     */
    private function normalizeRow(ImportBatch $batch, ImportRow $row, User $user, array $catalog): void
    {
        $raw = $row->raw ?? [];
        $errors = [];
        $warnings = [];

        foreach ($raw as $column => $value) {
            if (is_string($value) && $value !== '' && $value[0] === '=') {
                $errors[] = 'Fórmulas não são aceitas (coluna '.$column.'). Cole só o valor.';
            }
        }

        $typeInput = (string) (self::value($raw, 'tipo_evento') ?? '');
        $type = $catalog['types'][self::matchKey($typeInput)] ?? null;
        if ($typeInput === '') {
            $errors[] = 'Informe o tipo de evento.';
        } elseif (! $type) {
            $errors[] = "Tipo de evento «{$typeInput}» não existe. Veja a aba Listas válidas.";
        }

        $date = $this->parseDate(self::value($raw, 'data'));
        if (! $date) {
            $errors[] = 'Data inválida. Use dd/mm/aaaa.';
        }

        $start = $this->parseTime(self::value($raw, 'inicio'));
        if ($start === null) {
            $errors[] = 'Hora de início inválida. Use hh:mm.';
        }

        $endInput = self::value($raw, 'fim');
        $end = $endInput === null ? null : $this->parseTime($endInput);
        if ($endInput !== null && $end === null) {
            $errors[] = 'Hora de fim inválida. Use hh:mm.';
        }

        $startsAt = ($date && $start !== null) ? $date->setTime(intdiv($start, 60), $start % 60) : null;
        $endsAt = null;
        if ($startsAt) {
            $endsAt = $end !== null ? $date->setTime(intdiv($end, 60), $end % 60) : $startsAt->addHours(2);
            if ($endsAt->lte($startsAt)) {
                $errors[] = 'O fim precisa ser depois do início.';
            }
        }

        $placeInput = (string) (self::value($raw, 'casa_ou_local') ?? '');
        $house = $placeInput !== '' ? ($catalog['houses'][self::matchKey($placeInput)] ?? null) : null;
        $location = $house ? ($house->location_id ? $catalog['locationsById'][$house->location_id] ?? null : null) : null;
        if (! $house && $placeInput !== '') {
            $location = $catalog['locations'][self::matchKey($placeInput)] ?? null;
            if (! $location) {
                $errors[] = "Casa ou local «{$placeInput}» não encontrado nesta regional.";
            }
        }

        $adminInput = (string) (self::value($raw, 'administracao') ?? '');
        $administration = $adminInput !== '' ? ($catalog['administrations'][self::matchKey($adminInput)] ?? null) : null;
        if ($adminInput !== '' && ! $administration) {
            $errors[] = "Administração «{$adminInput}» não pertence a esta regional.";
        }

        $administrationId = null;
        if ($type) {
            if ($type->allowsAdministrationScope()) {
                $administrationId = $administration?->id ?? $batch->administration_id;
                if ($administrationId === null && ! in_array('regional', $type->allowedScopes(), true)) {
                    $administrationId = $house?->administration_id ?? ($location?->administration_id ?: null);
                }
            } elseif ($administration) {
                $errors[] = "«{$type->name}» é um evento regional; deixe a administração em branco.";
            }
        }

        $roomInput = (string) (self::value($raw, 'sala') ?? '');
        $room = null;
        if ($roomInput !== '') {
            $candidates = $catalog['rooms']->filter(fn (MeetingRoom $r) => self::matchKey($r->name) === self::matchKey($roomInput));
            $room = $candidates->first(fn (MeetingRoom $r) => $house && $r->owner_type === (new PrayerHouse)->getMorphClass() && (int) $r->owner_id === (int) $house->id)
                ?? $candidates->first(fn (MeetingRoom $r) => $administrationId && $r->owner_type === (new Administration)->getMorphClass() && (int) $r->owner_id === (int) $administrationId)
                ?? $candidates->first();
            if (! $room) {
                $errors[] = "Sala «{$roomInput}» não encontrada nesta regional.";
            }
        }

        $statusInput = self::matchKey((string) (self::value($raw, 'status') ?? ''));
        $status = match ($statusInput) {
            '', 'rascunho' => 'draft',
            'pendente', 'pendente aprovacao', 'aguardando aprovacao' => 'pending_approval',
            'publicado', 'publicar' => 'published',
            default => null,
        };
        if ($status === null) {
            $errors[] = 'Situação inválida. Use rascunho, pendente ou publicado.';
            $status = 'draft';
        }

        $canApprove = $type && $this->scopedAccess->canInScope($user, 'aprovar_evento', (int) $batch->regional_id, $administrationId, (int) $type->id);
        if ($status === 'published' && ! $canApprove) {
            $status = 'pending_approval';
            $warnings[] = 'Você não aprova este tipo: o evento vai para aprovação.';
        }

        $positionIds = [];
        $positionNames = [];
        $positionsInput = (string) (self::value($raw, 'publico_cargos') ?? '');
        if ($positionsInput !== '') {
            foreach (preg_split('/[;,|]+/', $positionsInput) ?: [] as $token) {
                $token = trim($token);
                if ($token === '') {
                    continue;
                }
                $position = $catalog['positions'][self::matchKey($token)] ?? null;
                if (! $position) {
                    $errors[] = "Cargo «{$token}» não está no catálogo desta regional.";

                    continue;
                }
                $positionIds[] = (int) $position->id;
                $positionNames[] = $position->name;
            }
        }

        $bulletin = $this->parseBool(self::value($raw, 'boletim'), true);
        $whatsapp = $this->parseBool(self::value($raw, 'whatsapp'), false);
        if ($bulletin === null || $whatsapp === null) {
            $errors[] = 'Boletim e WhatsApp aceitam sim ou não.';
        }
        $waTemplateId = null;
        if ($whatsapp) {
            $waTemplateId = $catalog['waTemplateId'];
            if (! $waTemplateId) {
                $whatsapp = false;
                $warnings[] = 'Sem template padrão de WhatsApp nesta regional: o aviso fica desligado.';
            }
        }

        if ($type && ! $this->scopedAccess->canInScope($user, 'criar_evento', (int) $batch->regional_id, $administrationId, (int) $type->id)) {
            $errors[] = "Você não pode criar «{$type->name}» neste âmbito.";
        }

        $title = trim((string) (self::value($raw, 'titulo') ?? '')) ?: ($type?->name ?? '');
        if (mb_strlen($title) > 255) {
            $errors[] = 'Título passa de 255 caracteres.';
        }
        $notes = trim((string) (self::value($raw, 'observacoes') ?? ''));
        $attendant = trim((string) (self::value($raw, 'atende') ?? ''));
        $importKey = trim((string) (self::value($raw, 'chave_externa') ?? '')) ?: null;
        if ($importKey !== null && mb_strlen($importKey) > 100) {
            $errors[] = 'Chave externa passa de 100 caracteres.';
        }

        $placeLabel = $house?->name ?? $location?->name ?? '';
        $adminLabel = $administrationId ? ($catalog['administrationsById'][$administrationId]->name ?? '') : 'Regional';

        $row->errors = $errors !== [] ? array_values(array_unique($errors)) : null;
        $row->status = $errors === [] ? ImportRow::STATUS_VALID : ImportRow::STATUS_INVALID;
        $row->conflict_type = null;
        $row->conflict_event_id = null;
        $row->signature = ($type && $date)
            ? sha1($type->id.'|'.$date->toDateString().'|'.($location?->id ?? self::matchKey($placeInput)))
            : null;

        $row->data = [
            'regional_id' => (int) $batch->regional_id,
            'administration_id' => $administrationId,
            'administration_explicit' => $administration !== null,
            'event_type_id' => $type?->id,
            'title' => $title,
            'description' => $notes !== '' ? $notes : null,
            'starts_at' => $startsAt?->format('Y-m-d H:i:s'),
            'ends_at' => $endsAt?->format('Y-m-d H:i:s'),
            'location_id' => $location?->id,
            'meeting_room_id' => $room?->id,
            'status' => $status,
            'include_on_baptism_list' => (bool) $bulletin,
            'whatsapp_enabled' => (bool) $whatsapp,
            'whatsapp_notice_template_id' => $waTemplateId,
            'public_position_ids' => $positionIds !== [] ? $positionIds : null,
            'attendant' => $attendant !== '' ? $attendant : null,
            'import_key' => $importKey,
        ];

        $row->display = [
            'type' => $type?->name ?? $typeInput,
            'title' => $title,
            'date' => $startsAt?->format('d/m/Y') ?? (string) (self::value($raw, 'data') ?? ''),
            'weekday' => $startsAt ? Str::ucfirst($startsAt->locale('pt_BR')->isoFormat('ddd')) : '',
            'time' => $startsAt ? $startsAt->format('H:i').' – '.$endsAt?->format('H:i') : '',
            'place' => $placeLabel !== '' ? $placeLabel : $placeInput,
            'administration' => $adminLabel,
            'room' => $room?->name ?? $roomInput,
            'status' => self::STATUS_LABELS[$status] ?? $status,
            'attendant' => $attendant,
            'positions' => $positionNames,
            'bulletin' => (bool) $bulletin,
            'whatsapp' => (bool) $whatsapp,
            'key' => $importKey,
            'notes' => $notes,
            'warnings' => $warnings,
            'incoming' => [
                'Título' => $title,
                'Tipo' => $type?->name ?? $typeInput,
                'Data' => $startsAt?->format('d/m/Y') ?? '—',
                'Horário' => $startsAt ? $startsAt->format('H:i').' – '.$endsAt?->format('H:i') : '—',
                'Local' => $placeLabel !== '' ? $placeLabel : '—',
                'Administração' => $adminLabel,
                'Sala' => $room?->name ?? '—',
                'Situação' => self::STATUS_LABELS[$status] ?? $status,
                'Boletim' => $bulletin ? 'Sim' : 'Não',
                'WhatsApp' => $whatsapp ? 'Sim' : 'Não',
            ],
        ];
    }

    /**
     * Uma query por bloco para eventos da janela + uma para chaves externas. Sem N+1.
     *
     * @param  list<ImportRow>  $rows
     * @param  array<string, mixed>  $catalog
     */
    private function detectConflicts(ImportBatch $batch, array $rows, User $user, array $catalog): void
    {
        $rid = (int) $batch->regional_id;
        $starts = array_map(fn (ImportRow $r) => CarbonImmutable::parse($r->data['starts_at']), $rows);
        $windowStart = min($starts)->startOfDay();
        $windowEnd = max($starts)->endOfDay();
        $columns = ['id', 'regional_id', 'administration_id', 'event_type_id', 'title', 'starts_at', 'ends_at', 'location_id', 'meeting_room_id', 'status', 'is_occurrence', 'parent_event_id', 'recurrence_frequency', 'include_on_baptism_list', 'whatsapp_enabled', 'meta'];

        $window = Event::query()
            ->where('regional_id', $rid)
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->whereBetween('starts_at', [$windowStart, $windowEnd])
            ->with(['eventType:id,name', 'location:id,name', 'meetingRoom:id,name', 'administration:id,name'])
            ->get($columns);

        $keys = array_values(array_filter(array_map(fn (ImportRow $r) => $r->data['import_key'] ?? null, $rows)));
        $byKey = collect();
        if ($keys !== []) {
            $byKey = Event::query()
                ->where('regional_id', $rid)
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->whereIn('meta->import_key', $keys)
                ->with(['eventType:id,name', 'location:id,name', 'meetingRoom:id,name', 'administration:id,name'])
                ->get($columns)
                ->keyBy(fn (Event $e) => (string) ($e->meta['import_key'] ?? ''));
        }

        $signatures = array_values(array_filter(array_map(fn (ImportRow $r) => $r->signature, $rows)));
        $currentIds = array_values(array_filter(array_map(fn (ImportRow $r) => $r->id, $rows)));
        $earlier = $batch->rows()
            ->whereIn('signature', $signatures ?: [''])
            ->whereNotIn('status', [ImportRow::STATUS_INVALID, ImportRow::STATUS_PENDING])
            ->when($currentIds !== [], fn ($q) => $q->whereNotIn('id', $currentIds))
            ->get(['id', 'row_number', 'signature'])
            ->groupBy('signature');

        usort($rows, fn (ImportRow $a, ImportRow $b) => $a->row_number <=> $b->row_number);
        $seen = [];

        foreach ($rows as $row) {
            $data = $row->data;
            $start = CarbonImmutable::parse($data['starts_at']);
            $end = CarbonImmutable::parse($data['ends_at']);
            $match = null;
            $type = null;

            if (($data['import_key'] ?? null) && $byKey->has($data['import_key'])) {
                $match = $byKey->get($data['import_key']);
                $type = ImportRow::CONFLICT_EXTERNAL_KEY;
            }

            if (! $match) {
                $match = $window->first(fn (Event $e) => (int) $e->event_type_id === (int) $data['event_type_id']
                    && $e->starts_at->toDateString() === $start->toDateString()
                    && (int) ($e->location_id ?? 0) === (int) ($data['location_id'] ?? 0));
                $type = $match ? ImportRow::CONFLICT_DUPLICATE : null;
            }

            if (! $match && $row->signature) {
                $earlierRow = collect($earlier->get($row->signature, []))->first(fn ($r) => $r->row_number < $row->row_number);
                if ($earlierRow || isset($seen[$row->signature])) {
                    $type = ImportRow::CONFLICT_IN_FILE;
                }
            }

            if (! $match && ! $type && ($data['meeting_room_id'] ?? null)) {
                $roomEvent = $window->first(fn (Event $e) => (int) $e->meeting_room_id === (int) $data['meeting_room_id']
                    && $e->starts_at->lt($end) && ($e->ends_at ?? $e->starts_at)->gt($start));
                if ($roomEvent) {
                    $match = $roomEvent;
                    $type = ImportRow::CONFLICT_ROOM;
                } elseif ($this->reservations->hasConflict((int) $data['meeting_room_id'], $start, $end)) {
                    $type = ImportRow::CONFLICT_ROOM;
                }
            }

            if ($row->signature) {
                $seen[$row->signature] = true;
            }

            if (! $type) {
                continue;
            }

            $display = $row->display;
            $row->status = ImportRow::STATUS_CONFLICT;
            $row->conflict_type = $type;
            $row->conflict_event_id = $match?->id;

            if ($match) {
                $lockReason = null;
                if ($match->is_occurrence || $match->parent_event_id || $match->recurrence_frequency) {
                    $lockReason = 'Faz parte de uma série recorrente: edite pela agenda.';
                } elseif (! Gate::forUser($user)->allows('update', $match)) {
                    $lockReason = 'Você não pode editar o evento existente.';
                }
                $display['existing'] = $this->snapshot($match);
                $display['existing_id'] = $match->agendaEditId();
                $display['conflict_locked'] = $lockReason !== null;
                $display['conflict_lock_reason'] = $lockReason;
            } else {
                $display['existing'] = null;
                $display['conflict_locked'] = true;
                $display['conflict_lock_reason'] = $type === ImportRow::CONFLICT_ROOM
                    ? 'Há uma reserva de sala neste horário.'
                    : 'Outra linha da planilha tem o mesmo tipo, dia e local.';
            }
            $row->display = $display;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data, bool $forUpdate): array
    {
        $payload = [
            'administration_id' => $data['administration_id'] ?? null,
            'event_type_id' => $data['event_type_id'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'location_id' => $data['location_id'] ?? null,
            'meeting_room_id' => $data['meeting_room_id'] ?? null,
            'include_on_baptism_list' => (bool) ($data['include_on_baptism_list'] ?? false),
            'whatsapp_enabled' => (bool) ($data['whatsapp_enabled'] ?? false),
            'whatsapp_notice_template_id' => $data['whatsapp_notice_template_id'] ?? null,
        ];

        if (! empty($data['public_position_ids'])) {
            $payload['public_position_ids'] = $data['public_position_ids'];
        }

        if ($forUpdate) {
            if (empty($data['administration_explicit'])) {
                unset($payload['administration_id']);
            }

            return $payload;
        }

        return $payload + [
            'regional_id' => $data['regional_id'],
            'attendance_mode' => 'in_person',
            'status' => $data['status'] ?? 'draft',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assignAttendant(Event $event, array $data): void
    {
        $name = $data['attendant'] ?? null;
        if (! $name) {
            return;
        }

        $servant = MinistryServant::query()
            ->where('regional_id', $event->regional_id)
            ->where('name_key', MinistryServant::nameKey($name))
            ->first();
        if ($servant) {
            $servant->assignTo($event);

            return;
        }

        $templateId = EventRoleTemplate::query()->where('slug', 'atende')->value('id');
        if ($templateId) {
            $event->roleAssignments()->create([
                'event_role_template_id' => $templateId,
                'assignee_label' => mb_substr($name, 0, 255),
            ]);
        }
    }

    private function parseDate(mixed $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value > 20000 && (float) $value < 80000) {
            return CarbonImmutable::instance(ExcelDate::excelToDateTimeObject((float) $value))->startOfDay();
        }

        $value = trim((string) $value);
        foreach (['!d/m/Y', '!d/m/y', '!Y-m-d', '!d-m-Y', '!d.m.Y'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat($format, $value);
            } catch (\Throwable) {
                continue;
            }
            if ($date !== false && $date !== null && $date->format(ltrim($format, '!')) === $value) {
                return $date;
            }
        }

        return null;
    }

    /** Minutos desde 00:00. */
    private function parseTime(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value >= 0 && (float) $value < 1) {
            return (int) round((float) $value * 1440) % 1440;
        }

        $value = Str::lower(trim((string) $value));
        if (preg_match('/^(\d{1,2})(?:[:h](\d{2})?)?$/', $value, $m)) {
            $h = (int) $m[1];
            $i = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;
            if ($h <= 23 && $i <= 59) {
                return $h * 60 + $i;
            }
        }

        return null;
    }

    private function parseBool(mixed $value, bool $default): ?bool
    {
        if ($value === null || $value === '') {
            return $default;
        }

        return match (self::matchKey((string) $value)) {
            'sim', 's', 'yes', 'y', '1', 'x', 'true', 'verdadeiro' => true,
            'nao', 'n', 'no', '0', 'false', 'falso' => false,
            default => null,
        };
    }
}
