<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\EventType;
use App\Models\MinistryServant;
use App\Models\Regional;
use App\Models\User;
use App\Services\SlugService;
use Carbon\Carbon;
use Database\Seeders\Concerns\SeedsEmbuAgendaSeries;
use Illuminate\Database\Seeder;

/**
 * Aplica a Marcação de Serviços jan–abr/2027 à agenda: atualiza o evento
 * do mesmo tipo, data e local ou cadastra um evento avulso.
 *
 * Ocorrência de série com horário diferente do PDF é cancelada e
 * substituída por evento avulso: mudar o horário da ocorrência faria a
 * reconciliação da série apagá-la no próximo seed da agenda. O evento pai
 * não pode ser cancelado (as ocorrências herdam o estado dele), por isso
 * só o horário dele muda; a regra da série fica como na agenda.
 */
class EmbuMarkings2027Seeder extends Seeder
{
    use SeedsEmbuAgendaSeries;

    private const TITLE_PREFIX = [
        'batismo' => 'Batismo',
        'reuniao-mocidade' => 'Reunião da Mocidade -',
        'ensaio-regional' => 'Ensaio Regional -',
        'culto-jovens-12' => 'Culto Para Jovens -',
    ];

    /** @var array{created: int, updated: int, rescheduled: int} */
    public array $stats = ['created' => 0, 'updated' => 0, 'rescheduled' => 0];

    public function run(): void
    {
        $regional = Regional::query()->where('slug', 'embu-das-artes')->first();
        if (! $regional) {
            return;
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = require database_path('seeders/data/embu_markings_2027_jan_abr.php');
        $types = EventType::query()->whereIn('slug', array_keys(self::TITLE_PREFIX))->pluck('id', 'slug');
        $locations = $this->seedLocations($regional, app(SlugService::class));
        $positionId = (new EmbuMinistryServantsSeeder)->anciaoPosition($regional)->id;
        $creatorId = User::query()->where('is_super_admin', true)->value('id') ?? User::query()->value('id');

        foreach ($rows as $row) {
            $typeId = $types[$row['type']] ?? null;
            $locationId = $locations[$row['location_key']] ?? null;
            if (! $typeId || ! $locationId) {
                continue;
            }

            $event = $this->apply($regional, $row, (int) $typeId, (int) $locationId, $creatorId);
            $this->servant($regional->id, $positionId, $row['anciao'])->assignTo($event);
        }

        $this->command?->info(sprintf(
            'Marcações 2027: %d criadas, %d atualizadas, %d remarcadas (ocorrência cancelada + avulso).',
            $this->stats['created'],
            $this->stats['updated'],
            $this->stats['rescheduled'],
        ));
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function apply(Regional $regional, array $row, int $typeId, int $locationId, ?int $creatorId): Event
    {
        $startsAt = Carbon::parse($row['on'].' '.$row['time']);
        $key = 'marcacao-2027-'.$row['type'].'-'.$row['on'].'-'.$row['location_key'];
        $libras = array_key_exists('libras', $row) ? ['has_libras' => (bool) $row['libras']] : [];

        $candidates = Event::query()
            ->where('regional_id', $regional->id)
            ->where('event_type_id', $typeId)
            ->where('location_id', $locationId)
            ->whereDate('starts_at', $row['on'])
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->get();

        $event = $candidates->first(fn (Event $e) => $e->starts_at->format('H:i') === $startsAt->format('H:i'))
            ?? $candidates->first(fn (Event $e) => ($e->meta['marking_key'] ?? null) === $key)
            ?? $candidates->first();

        if ($event && $event->starts_at->format('H:i') === $startsAt->format('H:i')) {
            $event->update($libras);
            $this->stats['updated']++;

            return $event;
        }

        if ($event && ! $event->is_occurrence) {
            $duration = $event->starts_at->diffInSeconds($event->ends_at);
            $event->update([
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addSeconds($duration),
            ] + $libras);
            $this->stats['updated']++;

            return $event;
        }

        if ($event) {
            $event->update([
                'status' => 'cancelled',
                'include_on_baptism_list' => false,
                'cancellation_reason' => 'Remarcado para '.$row['time'].' pela Marcação de Serviços jan–abr/2027.',
                'cancelled_at' => now(),
            ]);
            $this->stats['rescheduled']++;
        } else {
            $this->stats['created']++;
        }

        return Event::query()->create([
            'regional_id' => $regional->id,
            'title' => self::TITLE_PREFIX[$row['type']].' '.$row['place'],
            'description' => '',
            'event_type_id' => $typeId,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(2),
            'location_id' => $locationId,
            'attendance_mode' => 'in_person',
            'status' => 'published',
            'created_by' => $creatorId,
            'is_occurrence' => false,
            'parent_event_id' => null,
            'include_on_baptism_list' => true,
            'whatsapp_enabled' => false,
            'has_libras' => (bool) ($row['libras'] ?? false),
            'meta' => [
                'marking_key' => $key,
                'marking_source' => 'MARCACAO_DE_SERVICOS_REGIONAL_EA 2027 jan-abr',
            ],
        ]);
    }

    private function servant(int $regionalId, int $positionId, string $name): MinistryServant
    {
        return MinistryServant::query()
            ->where('regional_id', $regionalId)
            ->where('name_key', MinistryServant::nameKey($name))
            ->first()
            ?? MinistryServant::register($regionalId, $name, $positionId, '');
    }
}
