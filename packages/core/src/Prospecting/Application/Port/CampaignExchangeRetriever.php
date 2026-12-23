<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Exchange\FirstCampaignExchange;
use Prospecter\Core\Prospecting\Domain\Model\CampaignId;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface CampaignExchangeRetriever
{
    /**
     * @param list<ContactId> $contacts
     *
     * @return list<FirstCampaignExchange>
     */
    public function firstOf(AccountId $accountId, CampaignId $campaign, array $contacts): array;
}
