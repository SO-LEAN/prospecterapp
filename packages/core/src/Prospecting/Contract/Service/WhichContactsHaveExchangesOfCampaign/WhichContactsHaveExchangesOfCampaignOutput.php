<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichContactsHaveExchangesOfCampaign;

interface WhichContactsHaveExchangesOfCampaignOutput
{
    /**
     * @param list<ContactFirstExchange> $exchanges the first exchange in the campaign of each contact asked that has one
     */
    public function present(array $exchanges): void;
}
