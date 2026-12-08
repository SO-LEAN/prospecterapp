<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Port;

use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Model\LoggedExchange;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Port: the exchanges of the campaign that Prospecting has already logged with its recipients, before Campaigns
 * processes them from their facts (ADR 0195, 0261). It gives each recipient's first one. It asks Prospecting through
 * its published service `WhichContactsHaveExchangesOfCampaignService`.
 */
interface CampaignExchanges
{
    /**
     * @param list<ContactId> $recipients
     *
     * @return list<LoggedExchange>
     */
    public function loggedExchangesWith(AccountId $accountId, CampaignId $campaign, array $recipients): array;
}
