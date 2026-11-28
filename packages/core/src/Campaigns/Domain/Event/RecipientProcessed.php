<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Event;

use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * An exchange that Prospecting logged in the campaign processed a recipient still to handle. No member did it.
 *
 * @extends DomainEvent<null>
 */
final readonly class RecipientProcessed extends DomainEvent
{
    public function __construct(AccountId $accountId, public CampaignId $campaign, public ContactId $contact, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, null, $occurredAt);
    }

    public function subject(): CampaignId
    {
        return $this->campaign;
    }
}
