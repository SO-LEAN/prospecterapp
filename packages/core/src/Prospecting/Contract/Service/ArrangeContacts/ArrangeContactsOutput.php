<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ArrangeContacts;

interface ArrangeContactsOutput
{
    /**
     * @param list<string> $personIds in the order asked
     * @param string|null  $next      null after the last slice
     */
    public function present(array $personIds, ?string $next): void;
}
