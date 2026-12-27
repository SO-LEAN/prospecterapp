<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotAllowed;

final class NotTheAdministrator extends NotAllowed
{
    public static function ofTheClients(): self
    {
        return self::because('Only the account\'s administrators can configure its clients');
    }
}
