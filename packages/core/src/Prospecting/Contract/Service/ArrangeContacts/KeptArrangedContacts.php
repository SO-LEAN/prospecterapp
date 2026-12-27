<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ArrangeContacts;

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
