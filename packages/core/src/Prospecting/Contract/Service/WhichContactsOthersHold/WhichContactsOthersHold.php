<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold;

/**
 * Asks which of these persons wait for another member of the asker's account to attach them (ADR 0089, 0146). Until
 * then, only their holder deals with them. The query asks about a set. A single person is a set of one.
 */
final readonly class WhichContactsOthersHold
{
    /**
     * @param list<string> $personIds
     */
    public function __construct(
        public string $memberId,
        public array $personIds,
    ) {
    }
}
