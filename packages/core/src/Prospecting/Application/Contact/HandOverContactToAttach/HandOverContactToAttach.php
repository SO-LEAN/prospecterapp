<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\HandOverContactToAttach;

/**
 * A member was removed from the account: the administrator who removed them holds their contact to attach from now on.
 */
final readonly class HandOverContactToAttach
{
    public function __construct(
        public string $contactId,
        public string $formerHolderId,
        public string $holderId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
