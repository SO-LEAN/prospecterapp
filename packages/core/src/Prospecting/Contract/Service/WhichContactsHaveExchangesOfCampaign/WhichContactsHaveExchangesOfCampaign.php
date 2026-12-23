<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichContactsHaveExchangesOfCampaign;

final readonly class WhichContactsHaveExchangesOfCampaign
{
    /**
     * @param list<string> $contactIds
     */
    public function __construct(
        public string $accountId,
        public string $campaignId,
        public array $contactIds,
    ) {
    }
}
