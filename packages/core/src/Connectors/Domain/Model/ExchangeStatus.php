<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

enum ExchangeStatus: string
{
    case Planned = 'planned';
    case Done = 'done';
    case Missed = 'missed';
    case Cancelled = 'cancelled';
}
