<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotFound;
use Prospecter\Core\SharedKernel\Domain\Identity\Uuid;

final class UnknownOrganization extends NotFound
{
    public static function identifiedBy(Uuid $id): self
    {
        return new self(sprintf('Organization %s not found', $id));
    }
}
