<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\RequireTwoFactor;

final readonly class RequireTwoFactor
{
    public function __construct(
        public string $memberId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
