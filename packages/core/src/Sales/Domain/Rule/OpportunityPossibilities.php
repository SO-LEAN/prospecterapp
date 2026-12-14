<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Rule;

use Prospecter\Core\Sales\Domain\Model\OpportunityIntent;

/**
 * The intents an opportunity offers, given whether it is closed.
 */
final class OpportunityPossibilities
{
    /**
     * @return list<OpportunityIntent>
     */
    #[\NoDiscard]
    public static function given(bool $closed): array
    {
        return [
            ...($closed ? [] : [OpportunityIntent::MoveOpportunity, OpportunityIntent::WinOpportunity, OpportunityIntent::LoseOpportunity]),
            OpportunityIntent::ReviseOpportunity,
            OpportunityIntent::EraseOpportunity,
            OpportunityIntent::LinkExchange,
            OpportunityIntent::UnlinkExchange,
        ];
    }
}
