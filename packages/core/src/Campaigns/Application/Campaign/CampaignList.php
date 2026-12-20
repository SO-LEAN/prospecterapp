<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign;

use Prospecter\Core\Campaigns\Application\CampaignSheet;
use Prospecter\Core\Campaigns\Application\Port\ContactTagSources;
use Prospecter\Core\Campaigns\Domain\Model\MessageVariable;

/**
 * The team's campaigns, newest first (ADR 0144). It counts the contacts each one targets, and names the variables a
 * campaign's message can hold, even before any campaign exists.
 */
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
     * @return array<string, int> the count of contacts each campaign targets, by campaign id
     */
    #[\NoDiscard]
    public function targeted(): array
    {
        return CampaignTargets::counted($this->campaigns, $this->contacts);
    }

    /**
     * @return list<string> the names of the variables a campaign's message can hold
     */
    #[\NoDiscard]
    public function messageVariables(): array
    {
        return array_column(MessageVariable::cases(), 'value');
    }
}
