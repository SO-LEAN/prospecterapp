<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

/**
 * A reading that stopped at the most messages it may list is not complete (ADR 0154).
 */
final readonly class MailboxChanges
{
    /**
     * @param list<string> $messageIds
     */
    public function __construct(
        public array $messageIds,
        public string $historyId,
        public bool $complete,
    ) {
    }
}
