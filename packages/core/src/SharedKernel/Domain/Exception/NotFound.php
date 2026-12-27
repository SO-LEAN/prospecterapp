<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Exception;

/**
 * The caller also gets it for an aggregate they cannot reach, so they never learn that it exists.
 */
abstract class NotFound extends BusinessException
{
}
