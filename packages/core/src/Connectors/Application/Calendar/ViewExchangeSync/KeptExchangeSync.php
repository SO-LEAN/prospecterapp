<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Calendar\ViewExchangeSync;

use Prospecter\Core\Connectors\Application\Calendar\ExchangeSync;

final class KeptExchangeSync implements ViewExchangeSyncOutput
{
    public private(set) ?ExchangeSync $sync = null;

    public function present(?ExchangeSync $sync): void
    {
        $this->sync = $sync;
    }
}
