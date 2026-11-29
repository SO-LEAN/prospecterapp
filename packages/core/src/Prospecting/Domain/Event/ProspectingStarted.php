<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Event;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The account started prospecting the organization, with what the prospector knew about it: its identity, its contact
 * details, its links and website, its address and the place the geocoder gave it, the prospector's observations, and
 * the holding it belongs to. It is the start's only fact: a change of any of them comes later, as its own event. The
 * event names the holding, when there is one.
 */
final readonly class ProspectingStarted extends OrganizationEvent
{
    public function __construct(AccountId $accountId, MemberId $by, OrganizationId $organization, public ?OrganizationId $holding, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $organization, $occurredAt);
    }
}
