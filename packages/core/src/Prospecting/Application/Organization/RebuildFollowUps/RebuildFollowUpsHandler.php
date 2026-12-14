<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\RebuildFollowUps;

use Prospecter\Core\Prospecting\Application\Organization\FollowUpTracker;
use Prospecter\Core\Prospecting\Application\Port\ProspectedOrganizationsRetriever;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Port\WonOpportunities;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Port\UnitOfWork;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Recomputes the follow-up of every organization that an account prospects, with the opportunities won with it that
 * Sales lists. It gives one to the organizations prospected before the follow-ups were kept, and catches up one that
 * lags behind. A unit of work writes at most 100
 * items, so each organization's follow-up is its own unit, without a command's unit of work.
 */
final readonly class RebuildFollowUpsHandler implements CommandHandler
{
    public function __construct(
        private ProspectedOrganizationsRetriever $organizations,
        private FollowUpTracker $tracker,
        private UnitOfWork $unitOfWork,
        private WonOpportunities $wonOpportunities,
    ) {
    }

    public function __invoke(RebuildFollowUps $command): void
    {
        $won = [];

        foreach ($this->organizations->all() as $organization => $account) {
            $won[$account] ??= $this->wonOpportunities->byOrganizationOf(new AccountId($account));
            $this->inItsOwnUnit(fn () => $this->tracker->rebuild(new AccountId($account), new OrganizationId($organization), $won[$account][$organization] ?? [], $command->executedAt));
        }
    }

    /**
     * @param \Closure(): void $step
     */
    private function inItsOwnUnit(\Closure $step): void
    {
        $this->unitOfWork->begin();

        try {
            $step();
            $this->unitOfWork->commit();
        } finally {
            $this->unitOfWork->discard();
        }
    }
}
