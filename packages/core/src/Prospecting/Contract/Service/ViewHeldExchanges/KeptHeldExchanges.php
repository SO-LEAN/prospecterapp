<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges;

final class KeptHeldExchanges implements ViewHeldExchangesOutput
{
    /**
     * @var list<HeldExchangeResponse>
     */
    public private(set) array $exchanges = [];

    public function present(array $exchanges): void
    {
        $this->exchanges = $exchanges;
    }
}
