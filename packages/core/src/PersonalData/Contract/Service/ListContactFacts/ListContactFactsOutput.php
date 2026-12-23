<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\ListContactFacts;

interface ListContactFactsOutput
{
    /**
     * @param list<ContactFactsResponse> $facts none for an unknown account
     * @param string|null                $next  null when this slice is the last
     */
    public function present(array $facts, ?string $next): void;
}
