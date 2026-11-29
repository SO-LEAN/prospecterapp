<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Event;

use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * An ended campaign runs again: a recipient needs handling again, because the exchange that processed them was erased.
 * The campaign reacted, and none of its members did anything.
 *
 * @extends DomainEvent<null>
 */
final readonly class CampaignResumed extends DomainEvent
{
    public function __construct(AccountId $accountId, public CampaignId $campaign, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, null, $occurredAt);
    }

    public function subject(): CampaignId
    {
        return $this->campaign;
    }
}
