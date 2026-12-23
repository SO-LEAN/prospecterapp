<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ListExchangeFacts;

interface ListExchangeFactsOutput
{
    /**
     * @param list<ExchangeFactsResponse> $facts
     * @param string|null                 $next  null when this slice is the last
     */
    public function present(array $facts, ?string $next): void;
}
