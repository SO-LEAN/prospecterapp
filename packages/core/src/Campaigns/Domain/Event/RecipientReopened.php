<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Event;

use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * In Prospecting, a member erased the exchange that processed a recipient: the recipient is to handle again. The
 * campaign reacted, and none of its members did anything.
 *
 * @extends DomainEvent<null>
 */
final readonly class RecipientReopened extends DomainEvent
{
    public function __construct(AccountId $accountId, public CampaignId $campaign, public string $exchangeId, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, null, $occurredAt);
    }

    public function subject(): CampaignId
    {
        return $this->campaign;
    }
}
