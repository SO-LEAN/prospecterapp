<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Exception;

/**
 * Also what the caller cannot reach: the caller never learns that it exists.
 */
abstract class NotFound extends BusinessException
{
}
