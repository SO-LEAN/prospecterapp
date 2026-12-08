<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Exception;

use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\SharedKernel\Domain\Exception\NotFound;

final class UnknownSignUp extends NotFound
{
    public static function identifiedBy(SignUpId $id): self
    {
        return new self(sprintf('Sign-up %s not found', $id));
    }
}
