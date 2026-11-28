<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Event;

use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The exchange that processed a recipient went with its organization: the recipient stays processed, without it (ADR
 * 0155). The campaign reacted, and none of its members did anything.
 *
 * @extends DomainEvent<null>
 */
final readonly class RecipientExchangeForgotten extends DomainEvent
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
