<?php

declare(strict_types=1);

namespace App\Opportunities;

use App\Security\AccountResourceVoter;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;

/**
 * Whether the signed-in member can reach an opportunity: it must belong to their account (ADR 0081, 0263).
 *
 * @extends AccountResourceVoter<OpportunitySheet>
 */
final class OpportunityVoter extends AccountResourceVoter
{
    public const string ACCESS = 'OPPORTUNITY_ACCESS';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::ACCESS === $attribute && $subject instanceof OpportunitySheet;
    }

    protected function accountOf(object $subject): string
    {
        return $subject->accountId;
    }

    protected function unknownReason(): string
    {
        return 'unknownOpportunity';
    }
}
