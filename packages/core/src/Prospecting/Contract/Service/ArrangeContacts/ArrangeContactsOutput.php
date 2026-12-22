<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ArrangeContacts;

interface ArrangeContactsOutput
{
    /**
     * @param list<string> $personIds the slice's persons, in the order asked
     * @param string|null  $next      the cursor of the next slice, none after the last one
     */
    public function present(array $personIds, ?string $next): void;
}
