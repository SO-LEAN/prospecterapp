<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Port;

use Prospecter\Core\Connectors\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

interface BookedLanguages
{
    /**
     * None when nobody booked the exchange, or when its booker named no language.
     */
    public function languageOf(ExchangeId $exchange): ?Language;
}
