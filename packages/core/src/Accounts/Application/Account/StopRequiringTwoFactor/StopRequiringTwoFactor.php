<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\StopRequiringTwoFactor;

/**
 * An administrator lets every member of their account sign in with their password alone again.
 */
final readonly class StopRequiringTwoFactor
{
    public function __construct(
        public string $memberId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
