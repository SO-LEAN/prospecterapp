<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Exception;

/**
 * Not a refusal: the connection resumes the reading by the messages' dates (ADR 0154).
 */
final class HistoryExpired extends \RuntimeException
{
    public static function from(string $historyId): self
    {
        return new self(sprintf('The mailbox\'s history no longer goes back to %s', $historyId));
    }
}
