<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ViewExchange;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewExchangeOutput extends OutputPort
{
    public function present(ExchangeDetail $exchange): void;
}
