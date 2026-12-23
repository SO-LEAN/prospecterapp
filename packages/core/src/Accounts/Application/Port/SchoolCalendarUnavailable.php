<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

final class SchoolCalendarUnavailable extends \RuntimeException
{
    public static function because(string $reason, ?\Throwable $previous = null): self
    {
        return new self($reason, 0, $previous);
    }
}
