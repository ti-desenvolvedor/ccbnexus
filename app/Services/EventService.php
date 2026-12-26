<?php

namespace App\Services;

use App\Models\Administration;
use App\Models\Approval;
use App\Models\Event;
use App\Models\EventType;
use App\Models\User;
use App\Support\SimpleRichText;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventService
{
    public const BULLETIN_AUDIENCE_KEY = 'bulletin_audience';

    public const BULLETIN_AUDIENCE_MAX = 3000;

    public function __construct(
        protected EventRecurrenceService $recurrence,
        protected OrganizationalContextService $context,
        protected ScopedAccessService $scopedAccess,
    ) {}

    public function store(array $data, User $user): Event
    {
        return DB::transaction(function () use ($data, $user) {
            $data = $this->ensureRegionalOnCreate($data, $user);
            $data = $this->normalizeAdministrationOwner($data);
            $data = $this->recurrence->alignOpenSeriesStart($data);

            $status = $this->resolveWritableStatus($data['status'] ?? null, $user);
            $payload = collect($data)->except([
                'audience_ids', 'public_position_ids', 'approval_note',
                'recurrence_monthly_nth', 'recurrence_monthly_weekday', 'recurrence_months_filter', 'recurrence_months_list',
                'recurrence_interval_years', 'bulletin_audience',
            ])->all();
            if (array_key_exists('bulletin_audience', $data)) {
                $payload['meta'] = self::withBulletinAudience($payload['meta'] ?? null, $data['bulletin_audience']);
            }

            $event = Event::query()->create(array_merge($payload, [
                'created_by' => $user->id,
                'status' => $status,
            ]));

            if ($status === 'pending_approval') {
                $this->createPendingApproval($event, $user, $data['approval_note'] ?? null);
            }

            if (array_key_exists('public_position_ids', $data)) {
                $event->publicPositions()->sync(
                    collect($data['public_position_ids'] ?? [])->map(fn ($id) => (int) $id)->filter()->all()
                );
            }

            $this->recurrence->syncWeeklyOccurrences($event);

            return $event->fresh(['publicPositions']);
        });
    }

    public function update(Event $event, array $data, User $user): Event
    {
        return DB::transaction(function () use ($event, $data, $user) {
            $payload = collect($data)->except([
                'audience_ids', 'public_position_ids', 'approval_note',
                'recurrence_monthly_nth', 'recurrence_monthly_weekday', 'recurrence_months_filter', 'recurrence_months_list',
                'recurrence_interval_years', 'bulletin_audience',
            ])->all();
            if (array_key_exists('bulletin_audience', $data)) {
                $payload['meta'] = self::withBulletinAudience($payload['meta'] ?? $event->meta, $data['bulletin_audience']);
            }

            if (array_key_exists('status', $payload)) {
                $payload['status'] = $this->resolveWritableStatus($payload['status'], $user, $event->status);
            }

            if (array_key_exists('event_type_id', $payload) || array_key_exists('administration_id', $payload) || array_key_exists('regional_id', $payload)) {
                $merged = array_merge($event->only(['regional_id', 'administration_id', 'event_type_id']), $payload);
                $payload = array_merge($payload, $this->normalizeAdministrationOwner($merged));
            }

            $payload = $this->recurrence->alignOpenSeriesStart($payload, $event);

            $event->update($payload);
            if (array_key_exists('public_position_ids', $data)) {
                $event->publicPositions()->sync(
                    collect($data['public_position_ids'] ?? [])->map(fn ($id) => (int) $id)->filter()->all()
                );
                $event->unsetRelation('publicPositions');
            }
            $this->recurrence->reconcileOccurrences($event);

            return $event->fresh(['publicPositions']);
        });
    }

    /**
     * Duplicar: a cópia precisa mudar o início, o local ou a sala, senão vira um evento repetido.
     *
     * @param  array<string, mixed>  $data
     */
    public function assertDuplicateDiffers(Event $source, array $data): void
    {
        $sameStart = Carbon::parse((string) $data['starts_at'])->equalTo($source->starts_at);
        $samePlace = (int) ($data['location_id'] ?? 0) === (int) $source->location_id
            && (int) ($data['meeting_room_id'] ?? 0) === (int) $source->meeting_room_id;

        if ($sameStart && $samePlace) {
            throw ValidationException::withMessages([
                'starts_at' => __('A cópia está no mesmo dia, horário e local do original. Mude o dia, o horário ou o local.'),
            ]);
        }
    }

    public function recordDuplicate(Event $copy, Event $source, User $user): void
    {
        activity()
            ->performedOn($copy)
            ->causedBy($user)
            ->event('event_duplicated')
            ->withProperties([
                'source_event_id' => $source->id,
                'source_starts_at' => $source->starts_at?->toIso8601String(),
                'starts_at' => $copy->starts_at?->toIso8601String(),
            ])
            ->log('Evento criado a partir de uma cópia');
    }

    /** Texto de público do evento na lista de batismos; vazio volta ao texto do tipo. */
    public static function bulletinAudience(?Event $event): ?string
    {
        $text = trim((string) ($event?->meta[self::BULLETIN_AUDIENCE_KEY] ?? ''));

        return $text === '' ? null : $text;
    }

    /** Texto do editor (negrito, itálico, linhas, marcadores) só com as tags permitidas. */
    public static function normalizeBulletinAudience(mixed $text): string
    {
        $text = (string) $text;
        if (SimpleRichText::containsMarkup($text)) {
            $text = SimpleRichText::sanitize($text);
        }

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * @param  array<string, mixed>|null  $meta
     * @return array<string, mixed>|null
     */
    private static function withBulletinAudience(?array $meta, mixed $text): ?array
    {
        $meta ??= [];
        $text = self::normalizeBulletinAudience($text);
        if ($text === '') {
            unset($meta[self::BULLETIN_AUDIENCE_KEY]);
        } else {
            $meta[self::BULLETIN_AUDIENCE_KEY] = $text;
        }

        return $meta === [] ? null : $meta;
    }

    public function cancel(Event $event, User $user, string $reason): void
    {
        if (! $user->can('cancelar_evento', $event)) {
            abort(403);
        }
        $event->update([
            'status' => 'cancelled',
            'cancellation_reason' => $reason,
            'cancelled_at' => Carbon::now(),
            'cancelled_by' => $user->id,
        ]);
    }

    public function submitForApproval(Event $event, User $user, ?string $note = null): void
    {
        $event->update(['status' => 'pending_approval']);
        $this->createPendingApproval($event, $user, $note);
    }

    public function approve(Event $event, User $user, ?string $note = null): void
    {
        $event->update(['status' => 'published']);
        $event->approvals()->where('status', 'pending')->update([
            'status' => 'approved',
            'decided_by_user_id' => $user->id,
            'decided_at' => now(),
            'decision_note' => $note,
        ]);
    }

    public function reject(Event $event, User $user, ?string $note = null): void
    {
        $event->update(['status' => 'rejected']);
        $event->approvals()->where('status', 'pending')->update([
            'status' => 'rejected',
            'decided_by_user_id' => $user->id,
            'decided_at' => now(),
            'decision_note' => $note,
        ]);
    }

    protected function createPendingApproval(Event $event, User $user, ?string $note = null): void
    {
        Approval::query()->create([
            'approvable_type' => Event::class,
            'approvable_id' => $event->id,
            'status' => 'pending',
            'requested_by_user_id' => $user->id,
            'request_note' => $note,
        ]);
    }

    /**
     * Eventos sem regional só para super-admin; restantes herdam contexto ativo / vínculo do utilizador.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function ensureRegionalOnCreate(array $data, User $user): array
    {
        $regionalId = $data['regional_id'] ?? null;
        if ($regionalId !== null && $regionalId !== '' && (int) $regionalId > 0) {
            $data['regional_id'] = (int) $regionalId;

            return $data;
        }

        if ($user->isSuperAdmin()) {
            $data['regional_id'] = null;

            return $data;
        }

        $fallback = $this->context->activeRegionalId() ?? $user->organizationalRegionalId();
        if ($fallback === null) {
            throw ValidationException::withMessages([
                'regional_id' => [__('Selecione uma regional para o evento.')],
            ]);
        }

        $data['regional_id'] = $fallback;

        return $data;
    }

    /**
     * Invariantes de dono: tipos só-regionais forçam administration_id null;
     * tipos dual exigem adm coerente com a regional quando preenchida.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function normalizeAdministrationOwner(array $data): array
    {
        $typeId = $data['event_type_id'] ?? null;
        $adminId = $data['administration_id'] ?? null;
        $adminId = ($adminId !== null && $adminId !== '' && (int) $adminId > 0) ? (int) $adminId : null;
        $regionalId = isset($data['regional_id']) && (int) $data['regional_id'] > 0
            ? (int) $data['regional_id']
            : null;

        $type = $typeId ? EventType::query()->find((int) $typeId) : null;
        if (! $type) {
            $data['administration_id'] = $adminId;

            return $data;
        }

        if (! $type->allowsAdministrationScope()) {
            if ($adminId !== null) {
                throw ValidationException::withMessages([
                    'administration_id' => [__('Este tipo de evento é apenas regional; não pode ter administração dona.')],
                ]);
            }
            $data['administration_id'] = null;

            return $data;
        }

        if ($adminId !== null) {
            $admin = Administration::query()->find($adminId);
            if (! $admin) {
                throw ValidationException::withMessages([
                    'administration_id' => [__('Administração inválida.')],
                ]);
            }
            if ($regionalId && (int) $admin->regional_id !== $regionalId) {
                throw ValidationException::withMessages([
                    'administration_id' => [__('A administração não pertence à regional do evento.')],
                ]);
            }
            $data['administration_id'] = $adminId;
            if (! $regionalId) {
                $data['regional_id'] = (int) $admin->regional_id;
            }
        } else {
            $data['administration_id'] = null;
        }

        return $data;
    }

    /**
     * published só com aprovar_evento; restantes estados permitidos sem elevação.
     */
    protected function resolveWritableStatus(?string $requested, User $user, ?string $current = null): string
    {
        $requested = $requested ?: ($current ?: 'draft');
        $canPublish = $user->isSuperAdmin() || $user->can('aprovar_evento');

        if ($requested === 'published' && ! $canPublish) {
            return 'pending_approval';
        }

        if (! in_array($requested, ['draft', 'pending_approval', 'published', 'cancelled', 'rejected'], true)) {
            return 'draft';
        }

        return $requested;
    }
}
