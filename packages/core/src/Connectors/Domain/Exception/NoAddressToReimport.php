<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;

final class NoAddressToReimport extends NotPossibleInItsState
{
    public static function ofTheCorrespondent(): self
    {
        return self::because('The contact or organization has no e-mail address to search for');
    }
}
