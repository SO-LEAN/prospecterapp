<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\StopRequiringTwoFactor;

final readonly class StopRequiringTwoFactor
{
    public function __construct(
        public string $memberId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
