<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Exchange\FirstCampaignExchange;
use Prospecter\Core\Prospecting\Domain\Model\CampaignId;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the exchanges an account logged in a campaign, without restoring them (ADR 0088).
 */
interface CampaignExchangeRetriever
{
    /**
     * The first exchange in the campaign of each of these contacts with whom the account has one (ADR 0195, 0261).
     *
     * @param list<ContactId> $contacts
     *
     * @return list<FirstCampaignExchange>
     */
    public function firstOf(AccountId $accountId, CampaignId $campaign, array $contacts): array;
}
