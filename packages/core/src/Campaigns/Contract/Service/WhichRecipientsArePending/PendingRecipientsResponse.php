<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Service\WhichRecipientsArePending;

final readonly class PendingRecipientsResponse
{
    /**
     * @param string       $channel      `email`, `call`, `sms` or `linkedIn`
     * @param list<string> $recipientIds
     * @param list<string> $pendingIds   the recipients still to handle
     */
    public function __construct(
        public string $campaignId,
        public string $channel,
        public bool $started,
        public array $recipientIds,
        public array $pendingIds,
    ) {
    }
}
