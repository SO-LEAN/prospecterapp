<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Event;

use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/** A member added to a frozen campaign the contacts that carry some tags. */
final readonly class RecipientsAddedByTags extends DomainEvent
{
    /**
     * @param list<string>    $tags     the tags the member chose, besides the channel's
     * @param list<ContactId> $contacts the contacts that were not recipients yet
     */
    public function __construct(AccountId $accountId, MemberId $by, public CampaignId $campaign, public array $tags, public array $contacts, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $occurredAt);
    }

    public function subject(): CampaignId
    {
        return $this->campaign;
    }
}
