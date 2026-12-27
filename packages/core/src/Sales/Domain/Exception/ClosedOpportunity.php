<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Exception;

use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;

final class ClosedOpportunity extends NotPossibleInItsState
{
    public static function refused(OpportunityId $opportunity): self
    {
        return self::because('A closed opportunity is neither moved, won nor lost again', context: ['opportunity' => $opportunity->value]);
    }
}
