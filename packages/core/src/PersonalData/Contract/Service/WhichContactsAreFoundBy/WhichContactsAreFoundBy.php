<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\WhichContactsAreFoundBy;

/**
 * Which of the member's account's contacts a search finds by the beginning of their first or last name (ADR 0089). A
 * client uses it to find what these contacts belong to.
 */
final readonly class WhichContactsAreFoundBy
{
    public function __construct(
        public string $readerId,
        public string $search,
    ) {
    }
}
