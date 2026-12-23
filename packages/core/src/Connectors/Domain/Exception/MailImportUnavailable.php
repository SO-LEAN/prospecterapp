<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;

final class MailImportUnavailable extends NotPossibleInItsState
{
    public static function withoutTopic(): self
    {
        return self::because('The e-mail import is not available');
    }
}
