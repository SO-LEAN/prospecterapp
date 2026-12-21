<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\FollowUpSheet;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\Milestone;
use Prospecter\Core\Prospecting\Domain\Model\OpenOpportunity;
use Prospecter\Core\Prospecting\Domain\Model\OpportunityId;
use Prospecter\Core\Prospecting\Domain\Model\ProspectingStatus;

/**
 * Reads a follow-up the in-memory repository saved as a sheet, with the facts its item keeps.
 */
final class FollowUpSheets
{
    public static function of(FollowUp $followUp): FollowUpSheet
    {
        $state = StateOf::the($followUp);
        $lastExchange = $state->objectOrNull('lastExchange', Milestone::class);

        return new FollowUpSheet(
            organizationId: $followUp->organization()->value,
            lastExchangeAt: $lastExchange?->at,
            lastExchangeChannel: $lastExchange?->channel->value,
            plannedAt: array_map(static fn (Milestone $planned): \DateTimeImmutable => $planned->at, $state->listOf('planned', Milestone::class)),
            openToDos: $followUp->openToDos(),
            statusByExchanges: $state->object('byExchanges', ProspectingStatus::class)->value,
            won: [] !== $state->listOf('wonOpportunities', OpportunityId::class),
            lastConversationAt: $state->objectOrNull('lastConversation', Milestone::class)?->at,
            opportunityOpen: [] !== $state->listOf('openOpportunities', OpenOpportunity::class),
            missedCallAt: $followUp->missedCallAt(),
        );
    }
}
