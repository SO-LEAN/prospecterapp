<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges;

final readonly class ViewHeldExchanges
{
    /**
     * @param list<string> $exchangeIds
     */
    public function __construct(
        public string $accountId,
        public array $exchangeIds,
    ) {
    }
}
