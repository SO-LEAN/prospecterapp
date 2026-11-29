<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Event;

use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Nobody is left to handle in a started campaign: it ended. It names the member whose dismissal ended it, and nobody
 * when a reaction of the campaign did.
 *
 * @extends DomainEvent<MemberId|null>
 */
final readonly class CampaignEnded extends DomainEvent
{
    public function __construct(AccountId $accountId, ?MemberId $by, public CampaignId $campaign, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $occurredAt);
    }

    public function subject(): CampaignId
    {
        return $this->campaign;
    }
}
