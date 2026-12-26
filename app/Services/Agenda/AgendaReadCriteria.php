<?php

namespace App\Services\Agenda;

/**
 * Critério único de leitura da agenda (CAL-01). Sem janela em mode=series.
 */
final class AgendaReadCriteria
{
    public const MODE_OCCURRENCES = 'occurrences';

    public const MODE_SERIES = 'series';

    public const WINDOW_WEEK = 'week';

    /** 15 dias a partir do cursor (vista Calendário). */
    public const WINDOW_DAYS15 = 'days15';

    public const WINDOW_MONTH = 'month';

    /** Ano civil (CAL-YEAR-01). Excede MAX_RANGE_DAYS de week/month. */
    public const WINDOW_YEAR = 'year';

    /** Período livre `from`..`until` (datas inclusivas, até MAX_YEAR_RANGE_DAYS). Sem cursor. */
    public const WINDOW_RANGE = 'range';

    public const CHANNELS = ['bulletin', 'whatsapp', 'bulletin_only', 'whatsapp_only'];

    public function __construct(
        public readonly string $mode,
        public readonly ?string $window = null,
        public readonly ?string $cursor = null,
        public readonly string $search = '',
        public readonly ?int $eventTypeId = null,
        public readonly string $channel = '',
        public readonly string $status = '',
        public readonly bool $forPdf = false,
        public readonly int $page = 1,
        public readonly ?int $perPage = null,
        public readonly bool $hidePast = false,
        public readonly string $scope = '',
        public readonly ?int $administrationId = null,
        /** @var list<int> ids de evento ou de série (a série leva as ocorrências junto) */
        public readonly array $excludedEventIds = [],
        public readonly ?string $from = null,
        public readonly ?string $until = null,
    ) {}

    public static function pdf(
        string $cursor,
        string $search = '',
        ?int $eventTypeId = null,
        string $channel = '',
        string $status = '',
        string $scope = '',
        ?int $administrationId = null,
        array $excludedEventIds = [],
    ): self {
        return new self(
            mode: self::MODE_OCCURRENCES,
            window: self::WINDOW_MONTH,
            cursor: $cursor,
            search: $search,
            eventTypeId: $eventTypeId,
            channel: $channel,
            status: $status,
            forPdf: true,
            scope: $scope,
            administrationId: $administrationId,
            excludedEventIds: $excludedEventIds,
        );
    }
}
