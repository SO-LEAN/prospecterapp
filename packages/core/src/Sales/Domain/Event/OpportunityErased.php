<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Event;

use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The member erased the opportunity, after a typing error. The repository removes it next. It names the organization
 * the opportunity dealt with, which its facts no longer give. Its first version names none.
 *
 * @extends OpportunityEvent<MemberId>
 */
final readonly class OpportunityErased extends OpportunityEvent
{
    public function __construct(AccountId $accountId, MemberId $by, OpportunityId $opportunity, \DateTimeImmutable $occurredAt, public ?OrganizationId $organization = null)
    {
        parent::__construct($accountId, $by, $opportunity, $occurredAt);
    }
}
