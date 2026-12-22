<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Port;

use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Model\LoggedExchange;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface CampaignExchanges
{
    /**
     * @param list<ContactId> $recipients
     *
     * @return list<LoggedExchange> each recipient's first exchange of the campaign
     */
    public function loggedExchangesWith(AccountId $accountId, CampaignId $campaign, array $recipients): array;
}
