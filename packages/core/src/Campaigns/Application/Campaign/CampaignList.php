<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign;

use Prospecter\Core\Campaigns\Application\CampaignSheet;
use Prospecter\Core\Campaigns\Application\Port\ContactTagSources;
use Prospecter\Core\Campaigns\Domain\Model\MessageVariable;

final readonly class CampaignList
{
    /**
     * @param list<CampaignSheet>     $campaigns newest first
     * @param list<ContactTagSources> $contacts  every contact the account keeps, read only when a draft follows the tags
     */
    public function __construct(
        public array $campaigns,
        private array $contacts,
    ) {
    }

    /**
     * @return array<string, int> by campaign id
     */
    #[\NoDiscard]
    public function targeted(): array
    {
        return CampaignTargets::counted($this->campaigns, $this->contacts);
    }

    /**
     * @return list<string>
     */
    #[\NoDiscard]
    public function messageVariables(): array
    {
        return array_column(MessageVariable::cases(), 'value');
    }
}
