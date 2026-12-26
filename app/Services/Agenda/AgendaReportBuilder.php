<?php

namespace App\Services\Agenda;

use App\Models\Administration;
use App\Models\AgendaReport;
use App\Models\Regional;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Gera uma revisão nova do relatório anual da agenda na regional ativa (ou na administração ativa),
 * com a cópia dos dados congelada no momento da geração.
 */
class AgendaReportBuilder
{
    public const YEARS_AROUND = 2;

    public function __construct(
        protected AgendaYearBook $book,
        protected AgendaReportDocument $document,
        protected AgendaReportSettings $settings,
        protected RecurrenceHorizon $horizon,
    ) {}

    /**
     * @return list<int>
     */
    public static function allowedYears(): array
    {
        $current = (int) now()->year;

        return range($current - self::YEARS_AROUND, $current + self::YEARS_AROUND);
    }

    /**
     * Regional e administração do contexto, já com a permissão de gerar conferida.
     *
     * @return array{0: Regional, 1: ?Administration}
     */
    public static function owner(User $user, ?int $activeRegionalId, ?int $administrationId): array
    {
        $regional = $activeRegionalId ? Regional::query()->find($activeRegionalId) : null;
        $administration = $administrationId
            ? Administration::query()->whereKey($administrationId)->where('regional_id', $activeRegionalId)->first()
            : null;
        if (! $regional
            || ($administrationId && ! $administration)
            || ! Gate::forUser($user)->allows('generate', [AgendaReport::class, $regional, $administration])) {
            throw new AuthorizationException;
        }

        return [$regional, $administration];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function generate(User $user, ?int $activeRegionalId, int $year, array $input, ?int $administrationId = null): AgendaReport
    {
        [$regional, $administration, $settings, $document] = $this->compose($user, $activeRegionalId, $year, $input, $administrationId);

        $report = DB::transaction(function () use ($regional, $administration, $year, $settings, $document, $user) {
            // Revisões excluídas mantêm o número, para poderem ser restauradas.
            $last = AgendaReport::withTrashed()
                ->forScope($regional->id, $year, $administration?->id)
                ->lockForUpdate()
                ->max('revision');

            return AgendaReport::query()->create([
                'regional_id' => $regional->id,
                'administration_id' => $administration?->id,
                'year' => $year,
                'revision' => ((int) $last) + 1,
                'status' => AgendaReport::STATUS_DRAFT,
                'settings' => $settings,
                'document' => $document,
                'event_count' => (int) ($document['eventCount'] ?? 0),
                'created_by' => $user->id,
            ]);
        });

        activity()
            ->performedOn($report)
            ->causedBy($user)
            ->event('agenda_report_generated')
            ->withProperties([
                'regional_id' => $regional->id,
                'administration_id' => $administration?->id,
                'year' => $year,
                'revision' => $report->revision,
                'event_count' => $report->event_count,
                'scope' => $settings['scope'],
                'excluded_events' => $settings['excluded_events'],
            ])
            ->log('Relatório da agenda gerado');

        return $report;
    }

    /**
     * Refaz a revisão em rascunho com a agenda e a configuração atuais.
     * Aprovada não muda: aí é preciso uma revisão nova.
     *
     * @param  array<string, mixed>  $input
     */
    public function refresh(AgendaReport $report, User $user, ?int $activeRegionalId, array $input, ?int $administrationId = null): AgendaReport
    {
        if ($activeRegionalId === null || (int) $report->regional_id !== $activeRegionalId) {
            throw new AuthorizationException;
        }
        if ($report->administration_id !== null && (int) $report->administration_id !== (int) $administrationId) {
            throw new AuthorizationException;
        }
        if ($report->administration_id === null && $administrationId !== null) {
            throw new AuthorizationException;
        }

        [$regional, $administration, $settings, $document] = $this->compose(
            $user,
            $activeRegionalId,
            (int) $report->year,
            $input,
            $report->administration_id,
        );

        $report = DB::transaction(function () use ($report, $settings, $document, $user) {
            $locked = AgendaReport::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isDraft()) {
                throw ValidationException::withMessages([
                    'review' => [__('Esta revisão já foi aprovada e não muda mais. Gere uma revisão nova.')],
                ]);
            }

            $checks = $locked->checks()->count();
            $locked->checks()->delete();
            $locked->update([
                'settings' => $settings,
                'document' => $document,
                'event_count' => (int) ($document['eventCount'] ?? 0),
                'rejected_by' => null,
                'rejected_at' => null,
                'rejection_reason' => null,
            ]);

            activity()
                ->performedOn($locked)
                ->causedBy($user)
                ->event('agenda_report_updated')
                ->withProperties([
                    'regional_id' => $locked->regional_id,
                    'administration_id' => $locked->administration_id,
                    'year' => $locked->year,
                    'revision' => $locked->revision,
                    'event_count' => $locked->event_count,
                    'checks_cleared' => $checks,
                ])
                ->log('Relatório da agenda atualizado');

            return $locked->refresh();
        });

        return $report;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{0: Regional, 1: ?Administration, 2: array<string, mixed>, 3: array<string, mixed>}
     */
    protected function compose(User $user, ?int $activeRegionalId, int $year, array $input, ?int $administrationId): array
    {
        [$regional, $administration] = self::owner($user, $activeRegionalId, $administrationId);
        if (! in_array($year, self::allowedYears(), true)) {
            throw ValidationException::withMessages(['year' => [__('Escolha um ano entre :from e :to.', [
                'from' => self::allowedYears()[0],
                'to' => self::allowedYears()[count(self::allowedYears()) - 1],
            ])]]);
        }

        $settings = $this->settings->normalize($input, $administration !== null);

        $this->horizon->extendOpenSeries($regional->id);
        $composed = $this->book->compose(
            user: $user,
            year: $year,
            eventTypeId: $settings['event_type_id'],
            channel: $settings['channel'],
            status: $settings['status'],
            scope: $settings['scope'],
            administrationId: $administration?->id,
            excludedEventIds: $settings['excluded_events'],
            markRegional: $settings['mark_regional'] && in_array($settings['scope'], AgendaReportSettings::MIXED_SCOPES, true),
        );
        $composed['regionalName'] = $administration ? $administration->name.' · '.$regional->name : $regional->name;
        $scopeNote = match ($settings['scope']) {
            'regional' => 'só eventos regionais',
            'administration_regional' => 'com os eventos regionais',
            default => '',
        };
        if ($scopeNote !== '') {
            $composed['filterNote'] = $composed['filterNote'] === ''
                ? 'Filtro: '.$scopeNote
                : $composed['filterNote'].' · '.$scopeNote;
        }

        return [$regional, $administration, $settings, $this->document->apply($composed, $settings)];
    }
}
