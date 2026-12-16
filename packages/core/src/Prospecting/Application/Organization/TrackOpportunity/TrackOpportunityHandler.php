<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\TrackOpportunity;

use Prospecter\Core\Prospecting\Application\Organization\FollowUpTracker;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OpenOpportunity;
use Prospecter\Core\Prospecting\Domain\Model\OpportunityId;
use Prospecter\Core\Prospecting\Domain\Model\OpportunityState;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Recomputes the follow-up of an organization that an opportunity deals with, once it is open, won, lost or erased.
 */
final readonly class TrackOpportunityHandler implements CommandHandler
{
    public function __construct(private FollowUpTracker $tracker)
    {
    }

    public function __invoke(TrackOpportunity $command): void
    {
        $this->tracker->trackOpportunity(
            new AccountId($command->accountId),
            new OrganizationId($command->organizationId),
            new OpenOpportunity(new OpportunityId($command->opportunityId), null === $command->interlocutorId ? null : new ContactId($command->interlocutorId), $command->revision),
            OpportunityState::from($command->state),
            $command->executedAt,
        );
    }
}
