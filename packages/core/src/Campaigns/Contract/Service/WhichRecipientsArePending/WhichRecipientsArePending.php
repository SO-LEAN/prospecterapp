<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Service\WhichRecipientsArePending;

final readonly class WhichRecipientsArePending
{
    /**
     * @param list<string> $personIds
     */
    public function __construct(
        public string $accountId,
        public string $campaignId,
        public array $personIds,
    ) {
    }
}
