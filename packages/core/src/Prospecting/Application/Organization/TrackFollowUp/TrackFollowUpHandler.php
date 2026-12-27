<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\TrackFollowUp;

use Prospecter\Core\Prospecting\Application\Organization\FollowUpTracker;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class TrackFollowUpHandler implements CommandHandler
{
    public function __construct(private FollowUpTracker $tracker)
    {
    }

    public function __invoke(TrackFollowUp $command): void
    {
        $this->tracker->track(
            new AccountId($command->accountId),
            new OrganizationId($command->organizationId),
            $command->executedAt,
            null === $command->exchangeId ? null : new ExchangeId($command->exchangeId),
        );
    }
}
