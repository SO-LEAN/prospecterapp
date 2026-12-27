<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization;

final readonly class OrganizationAccount
{
    public function __construct(
        public string $organizationId,
        public string $accountId,
        public ?string $email,
    ) {
    }
}
