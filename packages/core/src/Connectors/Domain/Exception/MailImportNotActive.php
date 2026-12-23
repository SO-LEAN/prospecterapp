<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;

final class MailImportNotActive extends NotPossibleInItsState
{
    public static function toCatchUp(): self
    {
        return self::because('The e-mail import is not active');
    }
}
