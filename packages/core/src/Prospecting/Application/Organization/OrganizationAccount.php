<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization;

/**
 * The account that prospects an organization, and the organization's email if it has one.
 */
final readonly class OrganizationAccount
{
    public function __construct(
        public string $organizationId,
        public string $accountId,
        public ?string $email,
    ) {
    }
}
