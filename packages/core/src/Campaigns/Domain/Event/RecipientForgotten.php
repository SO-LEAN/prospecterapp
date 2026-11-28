<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Event;

use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * A recipient whose contact PersonalData forgot left the campaign, or stays in it as erased once it started. No member
 * did it.
 *
 * @extends DomainEvent<null>
 */
final readonly class RecipientForgotten extends DomainEvent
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
