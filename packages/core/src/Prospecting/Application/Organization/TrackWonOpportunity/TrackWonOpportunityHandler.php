<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\TrackWonOpportunity;

use Prospecter\Core\Prospecting\Application\Organization\FollowUpTracker;
use Prospecter\Core\Prospecting\Domain\Model\OpportunityId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Recomputes the follow-up of an organization that an opportunity was won with, or whose won opportunity was erased.
 */
final readonly class TrackWonOpportunityHandler implements CommandHandler
{
    public function __construct(private FollowUpTracker $tracker)
    {
    }

    public function __invoke(TrackWonOpportunity $command): void
    {
        $this->tracker->trackOpportunity(
            new AccountId($command->accountId),
            new OrganizationId($command->organizationId),
            new OpportunityId($command->opportunityId),
            $command->won,
            $command->executedAt,
        );
    }
}
