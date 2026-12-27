<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges;

interface ViewHeldExchangesOutput
{
    /**
     * @param list<HeldExchangeResponse> $exchanges
     */
    public function present(array $exchanges): void;
}
