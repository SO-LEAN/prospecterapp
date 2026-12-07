<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;

/**
 * The account's organization has no logo to remove.
 */
final class NoLogoToRemove extends NotPossibleInItsState
{
}
