<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Exception;

use Prospecter\Core\Connectors\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Exception\NotFound;

/**
 * It never says whether the organization exists, so that a member cannot probe another account's organizations.
 */
final class UnknownOrganization extends NotFound
{
    public static function withId(OrganizationId $id): self
    {
        return new self(sprintf('Organization %s not found', $id->value));
    }
}
