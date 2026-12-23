<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotAllowed;

final class NotTheHolder extends NotAllowed
{
    public static function ofTheExchange(): self
    {
        return self::because('Only the exchange\'s holder can push it');
    }
}
