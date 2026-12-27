<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\RemoveMyOrganizationLogo;

final readonly class RemoveMyOrganizationLogo
{
    public function __construct(
        public string $memberId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
