<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichContactsHaveExchangesOfCampaign;

interface WhichContactsHaveExchangesOfCampaignOutput
{
    /**
     * @param list<ContactFirstExchange> $exchanges
     */
    public function present(array $exchanges): void;
}
