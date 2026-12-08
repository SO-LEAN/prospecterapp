<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\Uuid;

/**
 * A sign-up's id. The person signing up signs in under it once their sign-up is accepted.
 */
final readonly class SignUpId extends Uuid
{
}
