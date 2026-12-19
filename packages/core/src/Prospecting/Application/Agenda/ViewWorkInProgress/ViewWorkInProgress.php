<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewWorkInProgress;

/**
 * Asks what a member of the account still has in progress at a moment.
 */
final readonly class ViewWorkInProgress
{
    public function __construct(
        public string $accountId,
        public string $memberId,
        public \DateTimeImmutable $at,
    ) {
    }
}
