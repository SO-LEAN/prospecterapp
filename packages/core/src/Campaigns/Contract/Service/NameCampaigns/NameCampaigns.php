<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Service\NameCampaigns;

final readonly class NameCampaigns
{
    /**
     * @param list<string> $campaignIds
     */
    public function __construct(
        public string $accountId,
        public array $campaignIds,
    ) {
    }
}
