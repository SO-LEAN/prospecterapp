<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ArrangeContacts;

/**
 * Keeps the answer as it is, for a client that reads it instead of showing it (ADR 0085).
 */
final class KeptArrangedContacts implements ArrangeContactsOutput
{
    /**
     * @var list<string>
     */
    public private(set) array $personIds = [];

    public private(set) ?string $next = null;

    public function present(array $personIds, ?string $next): void
    {
        $this->personIds = $personIds;
        $this->next = $next;
    }
}
