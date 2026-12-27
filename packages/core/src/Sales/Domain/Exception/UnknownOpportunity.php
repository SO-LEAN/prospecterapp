<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Exception;

use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\SharedKernel\Domain\Exception\NotFound;

final class UnknownOpportunity extends NotFound
{
    public static function identifiedBy(OpportunityId $id): self
    {
        return new self(sprintf('Opportunity %s not found', $id));
    }
}
