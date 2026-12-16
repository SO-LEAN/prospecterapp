<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

/**
 * The National Education did not give its school holidays: its service did not answer, or answered something else.
 */
final class SchoolCalendarUnavailable extends \RuntimeException
{
    public static function because(string $reason, ?\Throwable $previous = null): self
    {
        return new self($reason, 0, $previous);
    }
}
