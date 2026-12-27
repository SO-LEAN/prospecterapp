<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichContactsHaveExchangesOfCampaign;

final class KeptContacts implements WhichContactsHaveExchangesOfCampaignOutput
{
    /**
     * @var list<ContactFirstExchange>
     */
    public private(set) array $exchanges = [];

    /**
     * @param list<ContactFirstExchange> $exchanges
     */
    public function present(array $exchanges): void
    {
        $this->exchanges = $exchanges;
    }
}
