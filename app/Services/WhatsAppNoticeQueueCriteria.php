<?php

namespace App\Services;

final class WhatsAppNoticeQueueCriteria
{
    public const SEND_ALL = 'all';

    public const SEND_PENDING = 'pending';

    public const SEND_SENT = 'sent';

    public function __construct(
        public readonly string $search = '',
        public readonly bool $hidePast = true,
        public readonly string $sendStatus = self::SEND_ALL,
        public readonly int $page = 1,
        public readonly ?int $perPage = null,
    ) {}
}
