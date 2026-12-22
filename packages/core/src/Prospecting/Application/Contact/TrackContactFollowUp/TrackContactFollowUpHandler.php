<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\TrackContactFollowUp;

use Prospecter\Core\Prospecting\Application\Contact\ContactFollowUpTracker;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Recomputes the follow-up of a contact that a change to an exchange concerns.
 */
final readonly class TrackContactFollowUpHandler implements CommandHandler
{
    public function __construct(private ContactFollowUpTracker $tracker)
    {
    }

    public function __invoke(TrackContactFollowUp $command): void
    {
        $this->tracker->track(new AccountId($command->accountId), new ContactId($command->contactId), $command->executedAt, null === $command->exchangeId ? null : new ExchangeId($command->exchangeId));
    }
}
